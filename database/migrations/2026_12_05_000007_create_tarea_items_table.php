<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lista de pendientes (checklist tipo Trello) de cada tarea
        Schema::create('tarea_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarea_id')->constrained('tarea')->cascadeOnDelete();
            $table->string('texto', 255);
            $table->boolean('completado')->default(false);
            $table->timestamp('completado_at')->nullable();
            $table->foreignId('completado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->index(['tarea_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarea_items');
    }
};
