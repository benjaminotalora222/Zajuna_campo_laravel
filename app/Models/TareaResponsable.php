<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TareaResponsable extends Model
{
    protected $table = 'tarea_responsables';

    protected $fillable = ['tarea_id', 'nombre'];

    public function tarea()
    {
        return $this->belongsTo(Tarea::class, 'tarea_id');
    }

    /**
     * Nombres ya usados (responsables de proyectos y de tareas), para sugerirlos al escribir.
     */
    public static function nombresSugeridos(): array
    {
        return ProyectoResponsable::query()->pluck('nombre')
            ->concat(static::query()->pluck('nombre'))
            ->unique(fn ($n) => mb_strtolower($n))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
    }
}
