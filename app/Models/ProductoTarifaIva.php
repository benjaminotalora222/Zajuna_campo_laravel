<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tarifa de IVA asignada a un producto desde una fecha de vigencia. */
class ProductoTarifaIva extends Model
{
    protected $table = 'producto_tarifa_iva';

    protected $fillable = ['producto_id', 'tarifa_iva_id', 'porcentaje', 'fecha_vigencia', 'created_by'];

    protected function casts(): array
    {
        return [
            'porcentaje'     => 'float',
            'fecha_vigencia' => 'date',
        ];
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function tarifa()
    {
        return $this->belongsTo(TarifaIva::class, 'tarifa_iva_id');
    }
}
