<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fases de un proyecto de investigación: en qué fase va y qué le toca
        Schema::create('proyecto_fases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectoinvestigacion')->cascadeOnDelete();
            $table->unsignedInteger('orden');
            $table->string('nombre', 150);
            $table->text('que_toca')->nullable();          // actividades / entregables de la fase
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha_limite')->nullable();
            $table->enum('estado', ['pendiente', 'en_curso', 'completada'])->default('pendiente');
            $table->timestamp('iniciada_at')->nullable();
            $table->timestamp('completada_at')->nullable();
            $table->timestamps();

            $table->index(['proyecto_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proyecto_fases');
    }
};
