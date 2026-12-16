<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAuditoria extends Model
{
    protected $table    = 'logauditoria';
    protected $primaryKey = 'id';

    protected $fillable = [
        'idUsuario', 'modulo', 'accion', 'descripcionOperacion', 'fechaHora', 'fecha_utc', 'estado',
    ];

    private static ?bool $tieneFechaUtc = null;

    /** Indica si ya existe la columna fecha_utc (migración 2026_12_16_000001). */
    public static function tieneFechaUtc(): bool
    {
        if (static::$tieneFechaUtc === null) {
            try {
                static::$tieneFechaUtc = \Illuminate\Support\Facades\Schema::hasColumn('logauditoria', 'fecha_utc');
            } catch (\Throwable) {
                static::$tieneFechaUtc = false;
            }
        }
        return static::$tieneFechaUtc;
    }

    /**
     * Campos de fecha para un registro nuevo: fechaHora en la hora local configurada
     * (para filtros y compatibilidad) y fecha_utc con el momento exacto en UTC.
     */
    public static function camposFecha(): array
    {
        $campos = ['fechaHora' => now()];
        if (static::tieneFechaUtc()) {
            $campos['fecha_utc'] = now()->utc()->format('Y-m-d H:i:s');
        }
        return $campos;
    }

    /**
     * Fecha y hora para mostrar, en la zona horaria configurada en el sistema.
     * Si el registro tiene fecha_utc se convierte desde UTC; los registros anteriores
     * se muestran con su fechaHora original, sin cambios.
     */
    public function getFechaMostrarAttribute(): ?\Illuminate\Support\Carbon
    {
        $zona = config('app.timezone') ?: 'America/Bogota';
        $utc  = $this->attributes['fecha_utc'] ?? null;
        if ($utc) {
            return \Illuminate\Support\Carbon::parse($utc, 'UTC')->setTimezone($zona);
        }
        return $this->fechaHora ?? $this->created_at;
    }

    public $timestamps = true;

    protected function casts(): array
    {
        return [
            'fechaHora' => 'datetime',
        ];
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'idUsuario');
    }

    /**
     * Registra una entrada en el log de auditoría.
     */
    public static function registrar(
        string $modulo,
        string $accion,
        string $descripcion,
        string $estado = 'exitoso'
    ): void {
        try {
            static::create([
                'idUsuario'            => auth()->id(),
                'modulo'               => $modulo,
                'accion'               => $accion,
                'descripcionOperacion' => $descripcion,
                'estado'               => $estado,
            ] + static::camposFecha());
        } catch (\Throwable) {
            // No interrumpir el flujo si el log falla
        }
    }
}
