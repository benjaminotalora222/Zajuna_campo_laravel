<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Producto extends Model
{
    protected $table    = 'producto';
    protected $fillable = [
        'proveedor_id',
        // 'iva' ya no se llena desde el formulario: el IVA se asigna en Tarifas de IVA
        'categoria_id', 'nombre', 'descripcion', 'precio', 'unidad',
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

    /** Historial de tarifas de IVA asignadas (cada una con su fecha de vigencia). */
    public function asignacionesIva()
    {
        return $this->hasMany(ProductoTarifaIva::class, 'producto_id')
            ->orderByDesc('fecha_vigencia')->orderByDesc('id');
    }

    // ── Protección contra eliminación ─────────────────────────

    /**
     * IDs (de la lista dada) de los productos que ya se usaron en el sistema: tienen ventas,
     * movimientos de inventario, lotes u órdenes de pedido. Esos productos no se pueden eliminar.
     *
     * @return array<int, string> [producto_id => motivo]
     */
    public static function usosQueImpidenEliminar(iterable $ids): array
    {
        $ids = collect($ids)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        if (! $ids) return [];

        $fuentes = [
            'tiene ventas registradas' => fn () => DB::table('venta_items')->whereIn('idProducto', $ids)->pluck('idProducto')
                ->merge(DB::table('venta')->whereIn('idProducto', $ids)->pluck('idProducto')),
            'tiene movimientos de inventario' => fn () => DB::table('movimientoinventario')
                ->where(fn ($q) => $q->whereIn('producto_id', $ids)->orWhereIn('idProducto', $ids))
                ->get(['producto_id', 'idProducto'])
                ->flatMap(fn ($m) => [$m->producto_id, $m->idProducto]),
            'tiene lotes registrados en el inventario' => fn () => DB::table('lotes')->whereIn('producto_id', $ids)->pluck('producto_id'),
            'tiene órdenes de pedido' => fn () => DB::table('ordenpedido')->whereIn('producto_id', $ids)->pluck('producto_id')
                // las órdenes con varios productos los guardan en "detalles" (JSON)
                ->merge(DB::table('ordenpedido')->whereNotNull('detalles')->pluck('detalles')
                    ->flatMap(fn ($d) => collect(json_decode($d, true) ?: [])->pluck('producto_id'))),
        ];

        $usos = [];
        foreach ($fuentes as $motivo => $consulta) {
            foreach ($consulta() as $id) {
                $id = (int) $id;
                if ($id && in_array($id, $ids, true) && ! isset($usos[$id])) $usos[$id] = $motivo;
            }
        }
        return $usos;
    }

    /** Motivo por el que este producto no se puede eliminar, o null si nunca se ha usado. */
    public function motivoNoEliminable(): ?string
    {
        return self::usosQueImpidenEliminar([$this->id])[$this->id] ?? null;
    }

    // ── IVA según fecha de vigencia ───────────────────────────

    /**
     * Porcentaje de IVA de varios productos en una fecha: para cada producto se toma la
     * asignación con la fecha_vigencia más reciente que sea <= $fecha.
     * Si el producto no tiene asignaciones se usa el valor histórico de producto.iva.
     *
     * @return array<int, float> [producto_id => porcentaje]
     */
    public static function ivasEnFecha(iterable $ids, $fecha = null): array
    {
        $ids = collect($ids)->filter()->map(fn ($id) => (int) $id)->unique()->values();
        if ($ids->isEmpty()) return [];

        $dia = \Illuminate\Support\Carbon::parse($fecha ?? today())->toDateString();

        $resultado = ProductoTarifaIva::whereIn('producto_id', $ids)
            ->whereDate('fecha_vigencia', '<=', $dia)
            ->orderByDesc('fecha_vigencia')->orderByDesc('id')
            ->get(['producto_id', 'porcentaje'])
            ->unique('producto_id')
            ->mapWithKeys(fn ($a) => [(int) $a->producto_id => round((float) $a->porcentaje, 2)])
            ->all();

        $faltantes = $ids->diff(array_keys($resultado));
        if ($faltantes->isNotEmpty()) {
            foreach (static::whereIn('id', $faltantes)->pluck('iva', 'id') as $id => $iva) {
                $resultado[(int) $id] = round((float) $iva, 2);
            }
        }

        return $resultado;
    }

    /** Porcentaje de IVA de este producto en una fecha (hoy por defecto). */
    public function ivaEn($fecha = null): float
    {
        return static::ivasEnFecha([$this->id], $fecha)[$this->id] ?? 0.0;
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

    // ── Tiempo de permanencia en inventario (HU OPE-011) ──────

    /**
     * Agrega a la consulta la fecha de ingreso del lote más antiguo que todavía tiene unidades.
     * Con $ordenar = true deja primero los productos que llevan más tiempo guardados.
     */
    public function scopeConPermanencia($query, bool $ordenar = false)
    {
        if (empty($query->getQuery()->columns)) {
            $query->select('producto.*');
        }
        $query->addSelect(['fecha_ingreso_antigua' => Lote::query()
            ->selectRaw('MIN(COALESCE(fecha_entrada, ' . \App\Support\SqlFecha::fecha('created_at') . '))')
            ->whereColumn('lotes.producto_id', 'producto.id')
            ->where('cantidad_disponible', '>', 0)]);

        if ($ordenar) {
            $query->orderByRaw('fecha_ingreso_antigua IS NULL')->orderBy('fecha_ingreso_antigua')->orderBy('producto.nombre');
        }
        return $query;
    }

    /**
     * Días que lleva en inventario la unidad más antigua del producto (null si no hay existencias).
     * Devuelve ['dias' => int, 'desde' => Carbon, 'texto' => string, 'nivel' => reciente|medio|alto].
     */
    public function getPermanenciaAttribute(): ?array
    {
        $fecha = $this->attributes['fecha_ingreso_antigua'] ?? null;
        if ($fecha === null && !array_key_exists('fecha_ingreso_antigua', $this->attributes)) {
            $lote = $this->lotes()->where('cantidad_disponible', '>', 0)
                ->orderByRaw('COALESCE(fecha_entrada, ' . \App\Support\SqlFecha::fecha('created_at') . ')')->first();
            $fecha = $lote ? ($lote->fecha_entrada ?? $lote->created_at) : null;
        }
        if (!$fecha) return null;

        $desde = \Illuminate\Support\Carbon::parse($fecha)->startOfDay();
        $dias  = max(0, (int) $desde->diffInDays(today()));

        return [
            'dias'  => $dias,
            'desde' => $desde,
            'texto' => self::textoDias($dias),
            'nivel' => $dias >= 60 ? 'alto' : ($dias >= 30 ? 'medio' : 'reciente'),
        ];
    }

    /** "Hoy", "1 día", "45 días", "3 meses y 5 días"... */
    public static function textoDias(int $dias): string
    {
        if ($dias === 0) return 'Ingresó hoy';
        if ($dias < 60) return $dias === 1 ? '1 día' : "{$dias} días";
        $meses = intdiv($dias, 30);
        $resto = $dias % 30;
        return "{$meses} meses" . ($resto ? ' y ' . ($resto === 1 ? '1 día' : "{$resto} días") : '');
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
