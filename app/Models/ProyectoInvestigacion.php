<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProyectoInvestigacion extends Model
{
    protected $table = 'proyectoinvestigacion';

    protected $fillable = [
        'nombre', 'descripcion', 'objetivos', 'justificacion',
        'marcoTeorico', 'instructores', 'porcentajeAvance',
        'estado', 'fecha_inicio', 'fecha_fin', 'responsable_id', 'imagen',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio'    => 'date',
            'fecha_fin'       => 'date',
            'porcentajeAvance'=> 'float',
        ];
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function tareas()
    {
        return $this->hasMany(Tarea::class, 'proyecto_id');
    }

    public function responsables()
    {
        return $this->hasMany(ProyectoResponsable::class, 'proyecto_id')->orderBy('nombre');
    }

    public function fases()
    {
        return $this->hasMany(ProyectoFase::class, 'proyecto_id')->orderBy('orden');
    }

    /**
     * Recalcula el avance y el estado del proyecto a partir de sus fases.
     * Un proyecto pausado sigue pausado (solo se actualiza su avance).
     */
    public function recalcularDesdeFases(): void
    {
        $fases = $this->fases()->get();
        if ($fases->isEmpty()) {
            return;
        }

        $completadas = $fases->where('estado', 'completada')->count();
        $this->porcentajeAvance = (int) round($completadas * 100 / $fases->count());

        if ($this->estado !== 'pausado') {
            $this->estado = match (true) {
                $completadas === $fases->count()                 => 'completado',
                $fases->whereIn('estado', ['en_curso', 'completada'])->isNotEmpty() => 'en_progreso',
                default                                          => 'planificado',
            };
        }
        $this->save();
    }

    public function aprendices()
    {
        return $this->belongsToMany(Aprendiz::class, 'aprendiz_proyecto', 'proyecto_id', 'aprendiz_id')->withTimestamps();
    }
}
