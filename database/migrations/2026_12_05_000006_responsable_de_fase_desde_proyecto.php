<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El responsable de cada fase ya no es un usuario del sistema:
     * se elige entre los responsables registrados en el proyecto.
     */
    public function up(): void
    {
        Schema::table('proyecto_fases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsable_id');
            $table->foreignId('proyecto_responsable_id')->nullable()->after('que_toca')
                  ->constrained('proyecto_responsables')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('proyecto_fases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proyecto_responsable_id');
            $table->foreignId('responsable_id')->nullable()->after('que_toca')->constrained('users')->nullOnDelete();
        });
    }
};
