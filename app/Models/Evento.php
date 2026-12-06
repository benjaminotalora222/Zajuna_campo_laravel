<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evento extends Model
{
    protected $table = 'evento';

    protected $fillable = [
        'titulo', 'descripcion', 'tipo', 'espacio',
        'fecha', 'hora_inicio', 'hora_fin', 'creado_por',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function creadoPor()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function actividad()
    {
        return $this->hasOne(Actividad::class, 'evento_id');
    }

    // ── Choques de horario (HU OPE-006) ───────────────────────

    /**
     * Rango [inicio, fin) en minutos del día. Sin hora de inicio se toma el día completo;
     * sin hora de fin se asume una hora de duración.
     */
    public static function rangoMinutos(?string $horaInicio, ?string $horaFin): array
    {
        $min = fn(string $h) => ((int) substr($h, 0, 2)) * 60 + (int) substr($h, 3, 2);

        if (!$horaInicio) return [0, 24 * 60];
        $ini = $min($horaInicio);
        $fin = $horaFin ? $min($horaFin) : $ini + 60;
        return [$ini, max($fin, $ini + 1)];
    }

    private static function lugarNormalizado(?string $lugar): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $lugar)));
    }

    /**
     * Busca otro evento del mismo día que se cruce en horario.
     * Si los dos tienen lugar, solo hay choque cuando es el mismo lugar;
     * si alguno no tiene lugar, basta con que se crucen las horas.
     */
    public static function buscarConflicto(array $data, ?int $ignorarId = null): ?self
    {
        [$ini, $fin] = self::rangoMinutos($data['hora_inicio'] ?? null, $data['hora_fin'] ?? null);
        $lugar = self::lugarNormalizado($data['espacio'] ?? null);

        $mismosDia = self::whereDate('fecha', $data['fecha'])
            ->when($ignorarId, fn($q) => $q->where('id', '!=', $ignorarId))
            ->orderBy('hora_inicio')
            ->get();

        foreach ($mismosDia as $otro) {
            [$oIni, $oFin] = self::rangoMinutos($otro->hora_inicio, $otro->hora_fin);
            if (!($ini < $oFin && $oIni < $fin)) continue;

            $otroLugar = self::lugarNormalizado($otro->espacio);
            if ($lugar !== '' && $otroLugar !== '' && $lugar !== $otroLugar) continue;

            return $otro;
        }
        return null;
    }

    /** Texto legible del horario: "de 9:00 a. m. a 10:30 a. m." o "todo el día". */
    public function getHorarioTextoAttribute(): string
    {
        $fmt = fn($h) => \Illuminate\Support\Carbon::createFromFormat('H:i', substr($h, 0, 5))->format('g:i a');
        if (!$this->hora_inicio) return 'todo el día';
        return $this->hora_fin
            ? 'de ' . $fmt($this->hora_inicio) . ' a ' . $fmt($this->hora_fin)
            : 'desde las ' . $fmt($this->hora_inicio);
    }

    /** Mensaje para el usuario cuando hay un choque de horario. */
    public function mensajeConflicto(): string
    {
        $lugar = $this->espacio ? " en {$this->espacio}" : '';
        return "Choque de horario: ese día ya está programado «{$this->titulo}» {$this->horario_texto}{$lugar}. "
            . 'Cambia la hora, la fecha o el lugar para poder guardarlo.';
    }
}
