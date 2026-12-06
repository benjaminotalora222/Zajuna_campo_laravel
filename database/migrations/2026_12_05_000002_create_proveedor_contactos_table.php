<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Personas de contacto de cada proveedor (varias por proveedor)
        Schema::create('proveedor_contactos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')->constrained('proveedor')->cascadeOnDelete();
            $table->string('tipo_documento', 10);
            $table->string('numero_documento', 20);
            $table->string('nombre', 150);
            $table->string('telefono', 15);
            $table->timestamps();

            $table->unique(['proveedor_id', 'tipo_documento', 'numero_documento'], 'proveedor_contacto_documento_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proveedor_contactos');
    }
};
