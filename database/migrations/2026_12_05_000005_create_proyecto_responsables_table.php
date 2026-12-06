<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Personas responsables de un proyecto de investigación (varias por proyecto)
        Schema::create('proyecto_responsables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectoinvestigacion')->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->timestamps();

            $table->unique(['proyecto_id', 'nombre'], 'proyecto_responsable_nombre_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proyecto_responsables');
    }
};
