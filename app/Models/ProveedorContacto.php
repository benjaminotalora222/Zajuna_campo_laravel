<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProveedorContacto extends Model
{
    protected $table = 'proveedor_contactos';

    protected $fillable = ['proveedor_id', 'tipo_documento', 'numero_documento', 'nombre', 'telefono'];

    /** Tipos de documento permitidos (código => nombre). */
    public const TIPOS_DOCUMENTO = [
        'CC'  => 'Cédula de ciudadanía',
        'CE'  => 'Cédula de extranjería',
        'TI'  => 'Tarjeta de identidad',
        'NIT' => 'NIT',
        'PAS' => 'Pasaporte',
        'PPT' => 'Permiso por protección temporal',
    ];

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}
