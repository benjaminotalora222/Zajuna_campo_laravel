<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Asignación de tarifas de IVA a productos con fecha de vigencia.
 *
 * Cada fila dice: "desde fecha_vigencia, el producto X usa la tarifa Y".
 * El IVA de un producto en una fecha es la asignación con la fecha_vigencia más
 * reciente que sea <= a esa fecha. Las ventas guardan su propio porcentaje en
 * venta_items.porcentaje_iva, así que las ventas anteriores nunca cambian.
 *
 * No borra datos: la columna producto.iva se conserva (queda como valor histórico)
 * y su valor actual se copia como asignación inicial vigente desde 2000-01-01.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producto_tarifa_iva', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('producto')->cascadeOnDelete();
            $table->foreignId('tarifa_iva_id')->constrained('tarifas_iva')->restrictOnDelete();
            $table->decimal('porcentaje', 5, 2);
            $table->date('fecha_vigencia');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['producto_id', 'fecha_vigencia']);
            $table->index(['tarifa_iva_id', 'fecha_vigencia']);
        });

        // Asignación inicial: el IVA que cada producto ya tenía
        $tarifas = DB::table('tarifas_iva')->get(['id', 'porcentaje'])
            ->mapWithKeys(fn ($t) => [number_format((float) $t->porcentaje, 2, '.', '') => $t->id]);
        $ahora = now();

        DB::table('producto')->orderBy('id')->get(['id', 'iva'])->each(function ($p) use ($tarifas, $ahora) {
            $pct = number_format((float) ($p->iva ?? 0), 2, '.', '');
            $tarifaId = $tarifas[$pct] ?? null;
            if (!$tarifaId) return; // sin tarifa equivalente: sigue usando producto.iva como respaldo

            DB::table('producto_tarifa_iva')->insert([
                'producto_id'    => $p->id,
                'tarifa_iva_id'  => $tarifaId,
                'porcentaje'     => $pct,
                'fecha_vigencia' => '2000-01-01',
                'created_at'     => $ahora,
                'updated_at'     => $ahora,
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('producto_tarifa_iva');
    }
};
