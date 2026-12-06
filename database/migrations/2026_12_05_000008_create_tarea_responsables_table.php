<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Responsables de cada tarea, registrados solo con el nombre (varios por tarea)
        Schema::create('tarea_responsables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarea_id')->constrained('tarea')->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->timestamps();

            $table->unique(['tarea_id', 'nombre'], 'tarea_responsable_nombre_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarea_responsables');
    }
};
