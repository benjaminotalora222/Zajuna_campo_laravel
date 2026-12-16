<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Expresiones SQL de fecha que funcionan en MySQL/MariaDB, SQLite, PostgreSQL y SQL Server.
 * Se usan en selectRaw/groupByRaw en lugar de YEAR(), MONTH() o DATE() de MySQL.
 * $columna debe ser un nombre de columna fijo del código (nunca un dato del usuario).
 */
class SqlFecha
{
    private static function driver(): string
    {
        return DB::connection()->getDriverName();
    }

    /** Año de la columna, como número. */
    public static function anio(string $columna): string
    {
        return match (self::driver()) {
            'sqlite' => "CAST(strftime('%Y', {$columna}) AS INTEGER)",
            'pgsql'  => "CAST(EXTRACT(YEAR FROM {$columna}) AS INTEGER)",
            default  => "YEAR({$columna})",
        };
    }

    /** Mes (1-12) de la columna, como número. */
    public static function mes(string $columna): string
    {
        return match (self::driver()) {
            'sqlite' => "CAST(strftime('%m', {$columna}) AS INTEGER)",
            'pgsql'  => "CAST(EXTRACT(MONTH FROM {$columna}) AS INTEGER)",
            default  => "MONTH({$columna})",
        };
    }

    /** Solo la fecha (sin hora) de la columna. */
    public static function fecha(string $columna): string
    {
        return match (self::driver()) {
            'sqlite' => "date({$columna})",
            'pgsql', 'sqlsrv' => "CAST({$columna} AS DATE)",
            default  => "DATE({$columna})",
        };
    }
}
