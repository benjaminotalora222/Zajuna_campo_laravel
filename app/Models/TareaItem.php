<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TareaItem extends Model
{
    protected $table = 'tarea_items';

    protected $fillable = ['tarea_id', 'texto', 'completado', 'completado_at', 'completado_por', 'orden'];

    protected function casts(): array
    {
        return [
            'completado'    => 'boolean',
            'completado_at' => 'datetime',
        ];
    }

    public function tarea()
    {
        return $this->belongsTo(Tarea::class, 'tarea_id');
    }
}
