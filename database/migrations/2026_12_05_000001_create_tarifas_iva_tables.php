<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catálogo de tarifas de IVA (el porcentaje no se modifica una vez creado)
        Schema::create('tarifas_iva', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->decimal('porcentaje', 5, 2)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->boolean('activo')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Historial de vigencias: cada activación abre un periodo y cada desactivación lo cierra.
        // Los periodos pasados nunca se modifican, así el IVA no se puede cambiar hacia atrás.
        Schema::create('tarifas_iva_vigencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarifa_iva_id')->constrained('tarifas_iva')->cascadeOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->timestamps();

            $table->index(['tarifa_iva_id', 'fecha_inicio']);
        });

        // Tarifas que el sistema ya usaba, vigentes desde siempre para cubrir las ventas existentes
        $ahora = now();
        foreach ([
            ['nombre' => 'Exento / Sin IVA',    'porcentaje' => 0],
            ['nombre' => 'Tarifa diferencial',  'porcentaje' => 5],
            ['nombre' => 'Tarifa general',      'porcentaje' => 19],
        ] as $tarifa) {
            $id = DB::table('tarifas_iva')->insertGetId($tarifa + [
                'activo'     => true,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
            DB::table('tarifas_iva_vigencias')->insert([
                'tarifa_iva_id' => $id,
                'fecha_inicio'  => '2000-01-01',
                'fecha_fin'     => null,
                'created_at'    => $ahora,
                'updated_at'    => $ahora,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tarifas_iva_vigencias');
        Schema::dropIfExists('tarifas_iva');
    }
};
