<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Auditoría: guarda también el momento exacto en UTC.
 *
 * Solo agrega una columna que admite vacío. No modifica ni borra registros:
 * los registros anteriores quedan con fecha_utc vacía y se siguen mostrando
 * con su fechaHora original.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('logauditoria', 'fecha_utc')) {
            Schema::table('logauditoria', function (Blueprint $table) {
                $table->dateTime('fecha_utc')->nullable()->after('fechaHora');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('logauditoria', 'fecha_utc')) {
            Schema::table('logauditoria', function (Blueprint $table) {
                $table->dropColumn('fecha_utc');
            });
        }
    }
};
