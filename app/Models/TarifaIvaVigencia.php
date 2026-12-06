<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifaIvaVigencia extends Model
{
    protected $table = 'tarifas_iva_vigencias';

    protected $fillable = ['tarifa_iva_id', 'fecha_inicio', 'fecha_fin'];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin'    => 'date',
        ];
    }

    public function tarifa()
    {
        return $this->belongsTo(TarifaIva::class, 'tarifa_iva_id');
    }
}
