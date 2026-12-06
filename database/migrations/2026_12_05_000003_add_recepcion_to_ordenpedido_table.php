<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Datos de la recepción de la orden: lo realmente comprado frente a lo solicitado
        Schema::table('ordenpedido', function (Blueprint $table) {
            if (!Schema::hasColumn('ordenpedido', 'cantidad_comprada')) {
                $table->integer('cantidad_comprada')->nullable()->after('cantidad_solicitada');
            }
            if (!Schema::hasColumn('ordenpedido', 'fecha_recepcion')) {
                $table->dateTime('fecha_recepcion')->nullable()->after('fecha_envio');
            }
            if (!Schema::hasColumn('ordenpedido', 'recibido_por')) {
                $table->unsignedBigInteger('recibido_por')->nullable()->after('user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ordenpedido', function (Blueprint $table) {
            $table->dropColumn(['cantidad_comprada', 'fecha_recepcion', 'recibido_por']);
        });
    }
};
