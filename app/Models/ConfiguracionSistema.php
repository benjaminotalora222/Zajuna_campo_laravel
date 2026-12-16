<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionSistema extends Model
{
    protected $table    = 'configuracion_sistema';
    protected $fillable = ['clave', 'valor'];

    /**
     * Obtiene el valor de una clave. Retorna $default si no existe.
     */
    public static function get(string $clave, mixed $default = null): mixed
    {
        $row = static::where('clave', $clave)->first();
        return $row ? $row->valor : $default;
    }

    /**
     * Usa el "Nombre de la plataforma" de Configuración como nombre de la aplicación:
     * títulos de las páginas, remitente y asunto de los correos.
     */
    public static function aplicarNombrePlataforma(): void
    {
        try {
            $nombre = trim((string) static::get('nombre_plataforma', ''));
        } catch (\Throwable) {
            return;
        }
        if ($nombre !== '') {
            config(['app.name' => $nombre, 'mail.from.name' => $nombre]);
        }
    }

    /**
     * Indica si un interruptor de la configuración está encendido ('1').
     * Si la clave no existe se toma como encendido.
     */
    public static function activo(string $clave): bool
    {
        try {
            return (string) static::get($clave, '1') === '1';
        } catch (\Throwable) {
            return true;
        }
    }

    /**
     * Guarda o actualiza el valor de una clave.
     */
    public static function set(string $clave, mixed $valor): void
    {
        static::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
    }
}
