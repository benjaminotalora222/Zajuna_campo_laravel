<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos de la ejecución de transferencias y shows (HU OPE-007 / RF010)
 * y base para el dashboard de participación (HU ADM-010).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actividad', function (Blueprint $table) {
            $table->string('orientador', 150)->nullable()->after('espacio_fisico');
            $table->unsignedInteger('participantes')->nullable()->after('orientador');
            $table->boolean('no_planeada')->default(false)->after('participantes');
            $table->json('fotos')->nullable()->after('documentos');
            $table->json('asistencia')->nullable()->after('fotos');
        });
    }

    public function down(): void
    {
        Schema::table('actividad', function (Blueprint $table) {
            $table->dropColumn(['orientador', 'participantes', 'no_planeada', 'fotos', 'asistencia']);
        });
    }
};
