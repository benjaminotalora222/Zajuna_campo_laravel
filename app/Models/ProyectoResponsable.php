<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProyectoResponsable extends Model
{
    protected $table = 'proyecto_responsables';

    protected $fillable = ['proyecto_id', 'nombre'];

    /** Reglas de validación del nombre ("responsables.*.nombre" en el formulario de crear). */
    public static function reglas(string $prefijo = 'responsables.*.'): array
    {
        return [
            $prefijo . 'nombre' => array_merge(
                ['required', 'string', 'min:3', 'max:150', 'regex:/^\p{L}[\p{L}\s\-\.\']*$/u'],
                str_contains($prefijo, '*') ? ['distinct:ignore_case'] : []
            ),
        ];
    }

    public static function mensajes(string $prefijo = 'responsables.*.'): array
    {
        return [
            $prefijo . 'nombre.required' => 'Escribe el nombre del responsable.',
            $prefijo . 'nombre.min'      => 'El nombre del responsable debe tener al menos 3 caracteres.',
            $prefijo . 'nombre.max'      => 'El nombre del responsable no puede superar 150 caracteres.',
            $prefijo . 'nombre.regex'    => 'El nombre del responsable solo debe contener letras.',
            $prefijo . 'nombre.distinct' => 'Hay responsables repetidos.',
        ];
    }

    /** Normaliza una fila del formulario para guardarla (espacios de más fuera). */
    public static function limpiar(array $r): array
    {
        return ['nombre' => preg_replace('/\s+/u', ' ', trim($r['nombre']))];
    }

    public function proyecto()
    {
        return $this->belongsTo(ProyectoInvestigacion::class, 'proyecto_id');
    }
}
