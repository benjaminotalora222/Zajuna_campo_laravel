<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Tarea extends Model
{
    protected $table = 'tarea';

    protected $fillable = [
        'nombre', 'descripcion', 'responsable_id',
        'fecha_entrega', 'estado', 'prioridad', 'proyecto_id',
    ];

    protected function casts(): array
    {
        return ['fecha_entrega' => 'date'];
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    /** Mensajes de la regla del proyecto (toda tarea pertenece a un proyecto de investigación). */
    public const MENSAJES_PROYECTO = [
        'proyecto_id.required' => 'Selecciona el proyecto de investigación al que pertenece la tarea.',
        'proyecto_id.exists'   => 'El proyecto seleccionado no existe o no está a tu cargo.',
    ];

    /** Regla del proyecto: obligatorio; el operativo solo puede usar los proyectos a su cargo. */
    public static function reglaProyecto(): array
    {
        return ['required', Rule::exists('proyectoinvestigacion', 'id')->where(function ($q) {
            if ((int) auth()->user()?->role_id === 2) {
                $q->where('responsable_id', auth()->id());
            }
        })];
    }

    public function proyecto()
    {
        return $this->belongsTo(ProyectoInvestigacion::class, 'proyecto_id');
    }

    /** Responsables registrados por nombre (varios por tarea). */
    public function responsables()
    {
        return $this->hasMany(TareaResponsable::class, 'tarea_id')->orderBy('id');
    }

    /** Registra varios responsables por nombre (sin repetir, sin vacíos). */
    public function agregarResponsables(array $nombres): void
    {
        $existentes = $this->responsables()->pluck('nombre')->map(fn ($n) => mb_strtolower($n))->all();
        foreach ($nombres as $n) {
            $n = ProyectoResponsable::limpiar(['nombre' => (string) $n])['nombre'];
            if ($n === '' || in_array(mb_strtolower($n), $existentes, true)) continue;
            $this->responsables()->create(['nombre' => $n]);
            $existentes[] = mb_strtolower($n);
        }
    }

    /** Lista de pendientes de la tarea (checklist tipo Trello). */
    public function items()
    {
        return $this->hasMany(TareaItem::class, 'tarea_id')->orderBy('orden')->orderBy('id');
    }

    /**
     * Si la tarea tiene lista de pendientes, su estado depende de ella:
     * ninguno hecho → por iniciar · algunos → en progreso · todos → completada.
     */
    public function recalcularEstadoDesdeItems(): void
    {
        $total = $this->items()->count();
        if ($total === 0) {
            return;
        }
        $hechos = $this->items()->where('completado', true)->count();
        $this->update(['estado' => match (true) {
            $hechos === 0      => 'por_iniciar',
            $hechos === $total => 'completada',
            default            => 'en_progreso',
        }]);
    }

    /**
     * Mover la tarjeta de columna (arrastrar). Si tiene lista de pendientes:
     * a "Completadas" marca todo como hecho; a "Por iniciar" desmarca todo;
     * a "En progreso" no se puede (depende de cuántos ítems estén hechos).
     * Devuelve un mensaje de error o null si se movió.
     */
    public function moverAEstado(string $estado): ?string
    {
        if (!$this->items()->exists()) {
            $this->update(['estado' => $estado]);
            return null;
        }

        if ($estado === 'en_progreso') {
            return 'Esta tarea tiene lista de pendientes: pasa a "En progreso" sola cuando marques alguno de sus ítems.';
        }

        $hecho = $estado === 'completada';
        $this->items()->where('completado', !$hecho)->update([
            'completado'     => $hecho,
            'completado_at'  => $hecho ? now() : null,
            'completado_por' => $hecho ? auth()->id() : null,
        ]);
        $this->recalcularEstadoDesdeItems();
        return null;
    }

    /** Crea varios ítems al final de la lista (ignora líneas vacías). */
    public function agregarItems(array $textos): void
    {
        $orden = (int) $this->items()->max('orden');
        foreach ($textos as $t) {
            $t = trim(preg_replace('/\s+/u', ' ', (string) $t));
            if ($t !== '') {
                $this->items()->create(['texto' => mb_substr($t, 0, 255), 'orden' => ++$orden]);
            }
        }
    }

    /**
     * Determina si la tarea está vencida (fecha de entrega anterior a hoy y no completada).
     */
    public function getEsVencidaAttribute(): bool
    {
        return $this->fecha_entrega !== null
            && $this->fecha_entrega->startOfDay()->isBefore(now()->startOfDay())
            && $this->estado !== 'completada';
    }

    /**
     * Determina si la tarea vence pronto (en los próximos 3 días y no completada).
     */
    public function getEsProximaVencerAttribute(): bool
    {
        if ($this->fecha_entrega === null || $this->estado === 'completada' || $this->es_vencida) {
            return false;
        }

        return $this->fecha_entrega->startOfDay()->gte(now()->startOfDay())
            && $this->fecha_entrega->startOfDay()->lte(now()->addDays(3)->endOfDay());
    }

    /**
     * Texto descriptivo del tiempo restante o vencimiento.
     */
    public function getDiasRestantesTextoAttribute(): string
    {
        if ($this->estado === 'completada') {
            return 'Completada';
        }

        if (!$this->fecha_entrega) {
            return 'Sin fecha';
        }

        $diff = (int) now()->startOfDay()->diffInDays($this->fecha_entrega->startOfDay(), false);

        if ($diff < 0) {
            $dias = abs($diff);
            return $dias === 1 ? 'Venció ayer' : "Vencida hace {$dias} días";
        } elseif ($diff === 0) {
            return 'Vence hoy';
        } elseif ($diff === 1) {
            return 'Vence mañana';
        } else {
            return "Vence en {$diff} días";
        }
    }

    /**
     * Scope para tareas vencidas.
     */
    public function scopeVencidas($query)
    {
        return $query->whereNotNull('fecha_entrega')
            ->where('fecha_entrega', '<', now()->startOfDay())
            ->where('estado', '!=', 'completada');
    }

    /**
     * Scope para tareas próximas a vencer (por defecto dentro de 3 días).
     */
    public function scopeProximasVencer($query, $dias = 3)
    {
        return $query->whereNotNull('fecha_entrega')
            ->whereBetween('fecha_entrega', [now()->startOfDay(), now()->addDays($dias)->endOfDay()])
            ->where('estado', '!=', 'completada');
    }
}
