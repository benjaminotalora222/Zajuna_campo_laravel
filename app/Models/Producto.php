<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table    = 'producto';
    protected $fillable = [
        'proveedor_id',
        'categoria_id', 'nombre', 'descripcion', 'precio', 'iva', 'unidad',
        'stockMinimo', 'categoria',
        'codigoBarras', 'diasPerecederoMax', 'imagen', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'precio' => 'decimal:2',
            'iva'    => 'decimal:2',
        ];
    }

    // ── Relaciones ────────────────────────────────────────────

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function categoriaRelacion()
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function lotes()
    {
        return $this->hasMany(Lote::class, 'producto_id');
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoInventario::class, 'producto_id');
    }

    // ── Stock calculado desde movimientos ─────────────────────

    /**
     * Stock disponible = SUM(entradas) - SUM(salidas) en movimientos.
     * Usa la suma de cantidad_disponible de lotes activos para mayor eficiencia.
     */
    public function getStockCalculadoAttribute(): int
    {
        if ($this->relationLoaded('lotes')) {
            return (int) $this->lotes->sum('cantidad_disponible');
        }
        return (int) $this->lotes()->sum('cantidad_disponible');
    }

    /**
     * Accesor para stockActual que asegura que siempre devuelva el stock real calculado de los lotes.
     */
    public function getStockActualAttribute(): int
    {
        return $this->stock_calculado;
    }

    /**
     * Sincroniza la columna física stockActual en la tabla producto y actualiza la fecha de modificación.
     */
    public function sincronizarStock(): int
    {
        $total = (int) $this->lotes()->sum('cantidad_disponible');
        $this->updateQuietly(['stockActual' => $total]);
        $this->touch();
        return $total;
    }

    /**
     * Lote más próximo a vencer con stock disponible.
     */
    public function getLoteProximoVencerAttribute(): ?Lote
    {
        return $this->lotes()
            ->where('cantidad_disponible', '>', 0)
            ->whereNotNull('fecha_vencimiento')
            ->orderBy('fecha_vencimiento')
            ->first();
    }

    // ── Estado de stock ───────────────────────────────────────

    public function getStockEstadoAttribute(): string
    {
        $stock = $this->stock_calculado;
        if ($stock <= 0) return 'agotado';
        if ($this->stockMinimo !== null && $stock <= $this->stockMinimo) return 'bajo';
        return 'ok';
    }

    /**
     * Total de stock en lotes ya vencidos.
     */
    public function getStockVencidoAttribute(): int
    {
        return (int) $this->lotes()
            ->where('cantidad_disponible', '>', 0)
            ->whereNotNull('fecha_vencimiento')
            ->where('fecha_vencimiento', '<', now()->startOfDay())
            ->sum('cantidad_disponible');
    }

    /**
     * Genera un código de barras numérico único estilo EAN-13.
     */
    public static function generarCodigoBarras(): string
    {
        do {
            $codigo = '770' . str_pad((string) mt_rand(100000000, 999999999), 9, '0', STR_PAD_LEFT);
            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += (int)$codigo[$i] * ($i % 2 === 0 ? 1 : 3);
            }
            $checksum = (10 - ($sum % 10)) % 10;
            $codigoCompleto = $codigo . $checksum;
        } while (self::where('codigoBarras', $codigoCompleto)->exists());

        return $codigoCompleto;
    }
}
