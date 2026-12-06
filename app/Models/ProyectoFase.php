<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProyectoFase extends Model
{
    protected $table = 'proyecto_fases';

    protected $fillable = [
        'proyecto_id', 'orden', 'nombre', 'que_toca', 'proyecto_responsable_id',
        'fecha_limite', 'estado', 'iniciada_at', 'completada_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha_limite'  => 'date',
            'iniciada_at'   => 'datetime',
            'completada_at' => 'datetime',
        ];
    }

    public function proyecto()
    {
        return $this->belongsTo(ProyectoInvestigacion::class, 'proyecto_id');
    }

    /** Responsable de la fase: uno de los responsables registrados en el proyecto. */
    public function responsable()
    {
        return $this->belongsTo(ProyectoResponsable::class, 'proyecto_responsable_id');
    }

    public function getVencidaAttribute(): bool
    {
        return $this->estado !== 'completada' && $this->fecha_limite && $this->fecha_limite->lt(today());
    }
}
