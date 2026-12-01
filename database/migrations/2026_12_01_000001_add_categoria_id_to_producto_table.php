<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('producto', function (Blueprint $table) {
            $table->foreignId('categoria_id')
                ->nullable()
                ->after('categoria')
                ->constrained('categoria')
                ->nullOnDelete();
        });

        $categorias = DB::table('categoria')->get(['id', 'nombre'])
            ->mapWithKeys(fn ($categoria) => [mb_strtolower(trim($categoria->nombre)) => $categoria->id]);

        DB::table('producto')
            ->whereNotNull('categoria')
            ->whereNull('categoria_id')
            ->orderBy('id')
            ->chunkById(500, function ($productos) use ($categorias) {
                foreach ($productos as $producto) {
                    $nombre = mb_strtolower(trim($producto->categoria));

                    if ($categorias->has($nombre)) {
                        DB::table('producto')
                            ->where('id', $producto->id)
                            ->update(['categoria_id' => $categorias->get($nombre)]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('producto', function (Blueprint $table) {
            $table->dropForeign(['categoria_id']);
            $table->dropColumn('categoria_id');
        });
    }
};