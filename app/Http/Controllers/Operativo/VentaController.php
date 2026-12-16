<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\LogAuditoria;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\TarifaIva;
use App\Models\Venta;
use App\Models\VentaItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VentaController extends Controller
{
    private function soloOperativo()
    {
        if (!in_array(auth()->user()->role_id, [1, 2])) abort(403);

        if (auth()->user()->role_id === 2 && !auth()->user()->tieneAccesoVentas()) {
            abort(403, 'No tienes permisos asignados para acceder al módulo de ventas o el módulo se encuentra bloqueado. Contacta al superadministrador.');
        }
    }

    private function descontarStockFefo(Producto $producto, int $cantidad, string $motivo = 'Venta'): bool
    {
        $stockTotal = $producto->lotes()->where('cantidad_disponible', '>', 0)->sum('cantidad_disponible');

        if ($cantidad > $stockTotal) {
            return false;
        }

        $pendiente = $cantidad;
        $lotes = $producto->lotes()
            ->where('cantidad_disponible', '>', 0)
            ->orderByRaw('(fecha_vencimiento IS NULL), fecha_vencimiento ASC')
            ->get();

        foreach ($lotes as $lote) {
            if ($pendiente <= 0) break;
            $descuento = min($lote->cantidad_disponible, $pendiente);
            $lote->decrement('cantidad_disponible', $descuento);
            MovimientoInventario::create([
                'producto_id'     => $producto->id,
                'lote_id'         => $lote->id,
                'user_id'         => auth()->id(),
                'tipo'            => 'salida',
                'cantidad'        => $descuento,
                'motivo'          => $motivo,
                'fechaMovimiento' => now(),
            ]);
            $pendiente -= $descuento;
        }

        return true;
    }

    private function revertirStockFefo(Producto $producto, int $cantidad, string $motivo = 'Reverso de venta'): void
    {
        $lote = $producto->lotes()->orderByDesc('id')->first();

        if ($lote) {
            $lote->increment('cantidad_disponible', $cantidad);
            MovimientoInventario::create([
                'producto_id'     => $producto->id,
                'lote_id'         => $lote->id,
                'user_id'         => auth()->id(),
                'tipo'            => 'entrada',
                'cantidad'        => $cantidad,
                'motivo'          => $motivo,
                'fechaMovimiento' => now(),
            ]);
        }
    }

    public function index(Request $request)
    {
        $this->soloOperativo();

        $userId = auth()->user()->role_id === 2 ? auth()->id() : null;

        $query = Venta::with(['items.producto', 'usuario'])->orderByDesc('fechaVenta')->orderByDesc('id');

        if ($userId) {
            $query->where('idUsuario', $userId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('cliente', 'like', "%{$search}%")
                  ->orWhereHas('items.producto', fn($p) => $p->where('nombre', 'like', "%{$search}%"));
            });
        }

        if ($proveedorId = $request->input('proveedor_id')) {
            $query->whereHas('items.producto', fn($p) => $p->where('proveedor_id', $proveedorId));
        }

        if ($mes = $request->input('mes')) {
            $query->whereMonth('fechaVenta', $mes);
        }

        if ($anio = $request->input('anio')) {
            $query->whereYear('fechaVenta', $anio);
        }

        $ventas      = $query->paginate(10)->withQueryString();
        $productos   = Producto::with('lotes')->where('activo', true)->orderBy('nombre')->get();
        $proveedores = Proveedor::orderBy('nombre')->get();

        $hoy   = now();
        $stats = [
            'total_mes'    => Venta::when($userId, fn($q) => $q->where('idUsuario', $userId))->whereMonth('fechaVenta', $hoy->month)->whereYear('fechaVenta', $hoy->year)->count(),
            'ingresos_mes' => Venta::when($userId, fn($q) => $q->where('idUsuario', $userId))->whereMonth('fechaVenta', $hoy->month)->whereYear('fechaVenta', $hoy->year)->sum('total'),
            'total_hoy'    => Venta::when($userId, fn($q) => $q->where('idUsuario', $userId))->whereDate('fechaVenta', $hoy->toDateString())->count(),
            'ingresos_hoy' => Venta::when($userId, fn($q) => $q->where('idUsuario', $userId))->whereDate('fechaVenta', $hoy->toDateString())->sum('total'),
        ];

        $ventasMes = collect(range(5, 0))->map(function ($i) use ($hoy, $userId) {
            $fecha = $hoy->copy()->subMonths($i);
            return [
                'mes'      => $fecha->locale('es')->isoFormat('MMM'),
                'cantidad' => Venta::when($userId, fn($q) => $q->where('idUsuario', $userId))->whereMonth('fechaVenta', $fecha->month)->whereYear('fechaVenta', $fecha->year)->count(),
                'ingresos' => (float) Venta::when($userId, fn($q) => $q->where('idUsuario', $userId))->whereMonth('fechaVenta', $fecha->month)->whereYear('fechaVenta', $fecha->year)->sum('total'),
            ];
        });

        $anios = Venta::when($userId, fn($q) => $q->where('idUsuario', $userId))
                      ->selectRaw(\App\Support\SqlFecha::anio('fechaVenta') . ' as anio')
                      ->whereNotNull('fechaVenta')->distinct()->orderByDesc('anio')->pluck('anio');

        // Top productos más vendidos (respeta filtros de mes y año)
        $topProductosQuery = DB::table('venta_items')
            ->join('venta', 'venta_items.venta_id', '=', 'venta.id')
            ->join('producto', 'venta_items.idProducto', '=', 'producto.id');

        if ($userId) {
            $topProductosQuery->where('venta.idUsuario', $userId);
        }

        if ($proveedorId) {
            $topProductosQuery->where('producto.proveedor_id', $proveedorId);
        }
        if ($mes) {
            $topProductosQuery->whereMonth('venta.fechaVenta', $mes);
        }
        if ($anio) {
            $topProductosQuery->whereYear('venta.fechaVenta', $anio);
        }

        $topProductos = $topProductosQuery
            ->select(
                'producto.id',
                'producto.nombre',
                'producto.categoria',
                'producto.precio',
                DB::raw('SUM(venta_items.cantidad) as total_unidades'),
                DB::raw('SUM(venta_items.subtotal) as total_ventas'),
                DB::raw('COUNT(DISTINCT venta.id) as total_ordenes')
            )
            ->groupBy('producto.id', 'producto.nombre', 'producto.categoria', 'producto.precio')
            ->orderByDesc('total_unidades')
            ->orderByDesc('total_ventas')
            ->limit(5)
            ->get();

        $maxUnidadesTop = $topProductos->max('total_unidades') ?: 1;
        $totalVentasTop = $topProductos->sum('total_ventas') ?: 1;

        return view('operativo.ventas.index', compact('ventas', 'productos', 'proveedores', 'stats', 'ventasMes', 'anios', 'topProductos', 'maxUnidadesTop', 'totalVentasTop'));
    }

    /**
     * Dashboard de ventas por proveedor y rango de fechas (Operativo)
     */
    public function dashboard(Request $request)
    {
        $this->soloOperativo();

        $proveedorId = $request->input('proveedor_id');
        $periodo     = $request->input('periodo', 'este_mes');
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin    = $request->input('fecha_fin');

        $hoy = Carbon::today();

        // 1. Calcular rango de fechas
        if ($periodo === 'hoy') {
            $inicio = $hoy->copy()->startOfDay();
            $fin    = $hoy->copy()->endOfDay();
            $periodoTexto = 'Hoy (' . $inicio->format('d/m/Y') . ')';
        } elseif ($periodo === 'ayer') {
            $inicio = $hoy->copy()->subDay()->startOfDay();
            $fin    = $hoy->copy()->subDay()->endOfDay();
            $periodoTexto = 'Ayer (' . $inicio->format('d/m/Y') . ')';
        } elseif ($periodo === '7dias') {
            $inicio = $hoy->copy()->subDays(6)->startOfDay();
            $fin    = $hoy->copy()->endOfDay();
            $periodoTexto = 'Últimos 7 días (' . $inicio->format('d/m') . ' - ' . $fin->format('d/m/Y') . ')';
        } elseif ($periodo === '15dias') {
            $inicio = $hoy->copy()->subDays(14)->startOfDay();
            $fin    = $hoy->copy()->endOfDay();
            $periodoTexto = 'Últimos 15 días (' . $inicio->format('d/m') . ' - ' . $fin->format('d/m/Y') . ')';
        } elseif ($periodo === '30dias') {
            $inicio = $hoy->copy()->subDays(29)->startOfDay();
            $fin    = $hoy->copy()->endOfDay();
            $periodoTexto = 'Últimos 30 días (' . $inicio->format('d/m') . ' - ' . $fin->format('d/m/Y') . ')';
        } elseif ($periodo === 'este_mes') {
            $inicio = Carbon::now()->startOfMonth();
            $fin    = Carbon::now()->endOfMonth();
            $periodoTexto = 'Este mes (' . $inicio->locale('es')->isoFormat('MMMM YYYY') . ')';
        } elseif ($periodo === 'mes_anterior') {
            $inicio = Carbon::now()->subMonth()->startOfMonth();
            $fin    = Carbon::now()->subMonth()->endOfMonth();
            $periodoTexto = 'Mes anterior (' . $inicio->locale('es')->isoFormat('MMMM YYYY') . ')';
        } elseif ($periodo === 'anio_actual') {
            $inicio = Carbon::now()->startOfYear();
            $fin    = Carbon::now()->endOfYear();
            $periodoTexto = 'Año actual (' . $inicio->year . ')';
        } else {
            $periodo = 'rango';
            try {
                $inicio = $fechaInicio ? Carbon::parse($fechaInicio)->startOfDay() : Carbon::now()->startOfMonth();
            } catch (\Exception $e) {
                $inicio = Carbon::now()->startOfMonth();
            }
            try {
                $fin = $fechaFin ? Carbon::parse($fechaFin)->endOfDay() : Carbon::now()->endOfDay();
            } catch (\Exception $e) {
                $fin = Carbon::now()->endOfDay();
            }
            if ($inicio->gt($fin)) {
                $temp = $inicio;
                $inicio = $fin->copy()->startOfDay();
                $fin = $temp->copy()->endOfDay();
            }
            $periodoTexto = $inicio->isSameDay($fin)
                ? 'Día ' . $inicio->format('d/m/Y')
                : 'Del ' . $inicio->format('d/m/Y') . ' al ' . $fin->format('d/m/Y');
        }

        // Período anterior para variaciones
        $diasDiferencia = max(1, $inicio->diffInDays($fin) + 1);
        $inicioAnterior = $inicio->copy()->subDays($diasDiferencia)->startOfDay();
        $finAnterior    = $inicio->copy()->subSecond();

        // 2. Proveedores
        $proveedores = Proveedor::orderBy('nombre')->get();
        $proveedorActual = $proveedorId ? Proveedor::find($proveedorId) : null;

        $userId = auth()->user()->role_id === 2 ? auth()->id() : null;

        // 3. Query base
        $baseItemsQuery = DB::table('venta_items')
            ->join('venta', 'venta_items.venta_id', '=', 'venta.id')
            ->join('producto', 'venta_items.idProducto', '=', 'producto.id')
            ->leftJoin('proveedor', 'producto.proveedor_id', '=', 'proveedor.id');

        if ($userId) {
            $baseItemsQuery->where('venta.idUsuario', $userId);
        }

        if ($proveedorId) {
            $baseItemsQuery->where('producto.proveedor_id', $proveedorId);
        }

        // 4. KPIs
        $itemsPeriodo  = (clone $baseItemsQuery)->whereBetween('venta.fechaVenta', [$inicio, $fin]);
        $totalIngresos = (float) (clone $itemsPeriodo)->sum('venta_items.subtotal');
        $totalUnidades = (int) (clone $itemsPeriodo)->sum('venta_items.cantidad');
        $totalOrdenes  = (int) (clone $itemsPeriodo)->distinct('venta.id')->count('venta.id');
        $promedioVenta = $totalOrdenes > 0 ? round($totalIngresos / $totalOrdenes, 2) : 0;

        $itemsAnterior    = (clone $baseItemsQuery)->whereBetween('venta.fechaVenta', [$inicioAnterior, $finAnterior]);
        $ingresosAnterior = (float) (clone $itemsAnterior)->sum('venta_items.subtotal');
        $unidadesAnterior = (int) (clone $itemsAnterior)->sum('venta_items.cantidad');
        $ordenesAnterior  = (int) (clone $itemsAnterior)->distinct('venta.id')->count('venta.id');

        $varIngresos = $ingresosAnterior > 0 ? round((($totalIngresos - $ingresosAnterior) / $ingresosAnterior) * 100, 1) : 0;
        $varUnidades = $unidadesAnterior > 0 ? round((($totalUnidades - $unidadesAnterior) / $unidadesAnterior) * 100, 1) : 0;
        $varOrdenes  = $ordenesAnterior > 0 ? round((($totalOrdenes - $ordenesAnterior) / $ordenesAnterior) * 100, 1) : 0;

        // Participación en total tienda
        $totalTiendaIngresos = (float) DB::table('venta_items')
            ->join('venta', 'venta_items.venta_id', '=', 'venta.id')
            ->when($userId, fn($q) => $q->where('venta.idUsuario', $userId))
            ->whereBetween('venta.fechaVenta', [$inicio, $fin])
            ->sum('venta_items.subtotal');
        $porcentajeParticipacion = $totalTiendaIngresos > 0 ? round(($totalIngresos / $totalTiendaIngresos) * 100, 1) : 0;

        // 5. Puntos de gráfico temporal
        $esPorDia = $diasDiferencia <= 31;
        $puntosGrafico = collect();

        if ($esPorDia) {
            $diasMap = (clone $itemsPeriodo)
                ->selectRaw(\App\Support\SqlFecha::fecha('venta.fechaVenta') . ' as fecha, SUM(venta_items.subtotal) as total, SUM(venta_items.cantidad) as cantidad, COUNT(DISTINCT venta.id) as ordenes')
                ->groupByRaw(\App\Support\SqlFecha::fecha('venta.fechaVenta'))
                ->get()
                ->keyBy('fecha');

            $cursor = $inicio->copy();
            while ($cursor->lte($fin)) {
                $fStr = $cursor->format('Y-m-d');
                $d = $diasMap->get($fStr);
                $puntosGrafico->push([
                    'fecha'    => $fStr,
                    'label'    => $cursor->locale('es')->isoFormat('D MMM'),
                    'total'    => $d ? (float) $d->total : 0.0,
                    'cantidad' => $d ? (int) $d->cantidad : 0,
                    'ordenes'  => $d ? (int) $d->ordenes : 0,
                ]);
                $cursor->addDay();
            }
        } else {
            $mesesMap = (clone $itemsPeriodo)
                ->selectRaw(\App\Support\SqlFecha::anio('venta.fechaVenta') . ' as anio, ' . \App\Support\SqlFecha::mes('venta.fechaVenta') . ' as mes, SUM(venta_items.subtotal) as total, SUM(venta_items.cantidad) as cantidad, COUNT(DISTINCT venta.id) as ordenes')
                ->groupByRaw(\App\Support\SqlFecha::anio('venta.fechaVenta') . ', ' . \App\Support\SqlFecha::mes('venta.fechaVenta'))
                ->get()
                ->keyBy(fn($row) => sprintf('%04d-%02d', $row->anio, $row->mes));

            $cursor = $inicio->copy()->startOfMonth();
            while ($cursor->lte($fin)) {
                $fKey = $cursor->format('Y-m');
                $d = $mesesMap->get($fKey);
                $puntosGrafico->push([
                    'fecha'    => $fKey,
                    'label'    => $cursor->locale('es')->isoFormat('MMM YYYY'),
                    'total'    => $d ? (float) $d->total : 0.0,
                    'cantidad' => $d ? (int) $d->cantidad : 0,
                    'ordenes'  => $d ? (int) $d->ordenes : 0,
                ]);
                $cursor->addMonth();
            }
        }

        $maxGraficoTotal = $puntosGrafico->max('total') ?: 1;

        // 6. Ranking de proveedores en este rango
        $rankingProveedores = DB::table('venta_items')
            ->join('venta', 'venta_items.venta_id', '=', 'venta.id')
            ->join('producto', 'venta_items.idProducto', '=', 'producto.id')
            ->leftJoin('proveedor', 'producto.proveedor_id', '=', 'proveedor.id')
            ->when($userId, fn($q) => $q->where('venta.idUsuario', $userId))
            ->whereBetween('venta.fechaVenta', [$inicio, $fin])
            ->select(
                'producto.proveedor_id',
                DB::raw('COALESCE(proveedor.nombre, "Sin Proveedor") as proveedor_nombre'),
                'proveedor.codigo',
                'proveedor.tipo',
                'proveedor.estado',
                DB::raw('SUM(venta_items.subtotal) as total_ventas'),
                DB::raw('SUM(venta_items.cantidad) as total_unidades'),
                DB::raw('COUNT(DISTINCT venta.id) as total_ordenes')
            )
            ->groupBy('producto.proveedor_id', 'proveedor.nombre', 'proveedor.codigo', 'proveedor.tipo', 'proveedor.estado')
            ->orderByDesc('total_ventas')
            ->get();

        $maxVentasProveedor = $rankingProveedores->max('total_ventas') ?: 1;

        // 7. Top Productos más vendidos en el rango
        $topProductos = (clone $itemsPeriodo)
            ->select(
                'producto.id',
                'producto.nombre',
                'producto.categoria',
                'producto.precio',
                'producto.proveedor_id',
                DB::raw('COALESCE(proveedor.nombre, "Sin Proveedor") as proveedor_nombre'),
                DB::raw('SUM(venta_items.cantidad) as total_unidades'),
                DB::raw('SUM(venta_items.subtotal) as total_ventas'),
                DB::raw('COUNT(DISTINCT venta.id) as total_ordenes')
            )
            ->groupBy('producto.id', 'producto.nombre', 'producto.categoria', 'producto.precio', 'producto.proveedor_id', 'proveedor.nombre')
            ->orderByDesc('total_ventas')
            ->limit(8)
            ->get();

        $maxTopUnidades = $topProductos->max('total_unidades') ?: 1;

        // 8. Categorías
        $distribucionCategorias = (clone $itemsPeriodo)
            ->select(
                'producto.categoria',
                DB::raw('SUM(venta_items.subtotal) as total'),
                DB::raw('SUM(venta_items.cantidad) as unidades')
            )
            ->whereNotNull('producto.categoria')
            ->groupBy('producto.categoria')
            ->orderByDesc('total')
            ->get();

        $totalCategorias = $distribucionCategorias->sum('total') ?: 1;

        // 9. Ventas recientes
        $ventasRecientesQuery = Venta::with(['items.producto.proveedor', 'usuario'])
            ->whereBetween('fechaVenta', [$inicio, $fin]);

        if ($proveedorId) {
            $ventasRecientesQuery->whereHas('items.producto', fn($p) => $p->where('proveedor_id', $proveedorId));
        }

        $ventasRecientes = $ventasRecientesQuery
            ->orderByDesc('fechaVenta')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('operativo.ventas.dashboard', compact(
            'proveedores', 'proveedorActual', 'proveedorId', 'periodo',
            'fechaInicio', 'fechaFin', 'inicio', 'fin', 'periodoTexto',
            'totalIngresos', 'totalUnidades', 'totalOrdenes', 'promedioVenta',
            'varIngresos', 'varUnidades', 'varOrdenes', 'porcentajeParticipacion', 'totalTiendaIngresos',
            'puntosGrafico', 'maxGraficoTotal', 'esPorDia',
            'rankingProveedores', 'maxVentasProveedor',
            'topProductos', 'maxTopUnidades',
            'distribucionCategorias', 'totalCategorias',
            'ventasRecientes'
        ));
    }

    private function validarDatosVenta(Request $request): void
    {
        $messages = [
            'fechaVenta.required'            => 'La fecha de la venta es obligatoria.',
            'fechaVenta.before_or_equal'     => 'La fecha de la venta no puede ser una fecha futura.',
            'cliente.regex'                  => 'El nombre del cliente no puede comenzar con números y solo debe contener letras.',
            'items.required'                 => 'Debes agregar al menos un producto a la venta.',
            'items.min'                      => 'Debes agregar al menos un producto a la venta.',
            'items.*.cantidad.required'      => 'La cantidad es obligatoria.',
            'items.*.cantidad.integer'       => 'La cantidad debe ser un número entero.',
            'items.*.cantidad.min'           => 'La cantidad debe ser mayor a 0.',
            'items.*.cantidad.max'           => 'La cantidad no puede superar 999.999.',
            'items.*.precioUnitario.required'=> 'El precio unitario es obligatorio.',
            'items.*.precioUnitario.numeric' => 'El precio debe ser un número válido.',
            'items.*.precioUnitario.min'     => 'El precio no puede ser negativo.',
            'items.*.precioUnitario.max'     => 'El precio no puede exceder $99.999.999,99.',
            'items.*.porcentaje_iva.numeric' => 'El porcentaje de IVA debe ser un número.',
            'items.*.porcentaje_iva.min'     => 'El IVA no puede ser negativo.',
            'items.*.porcentaje_iva.max'     => 'El IVA no puede superar el 100%.',
        ];

        $request->validate([
            'fechaVenta'             => 'required|date|before_or_equal:today',
            'cliente'                => ['nullable', 'string', 'max:255', 'regex:/^\p{L}[\p{L}\s\-\.\'\(\)]*$/u'],
            'observaciones'          => 'nullable|string|max:500',
            'items'                  => 'required|array|min:1',
            'items.*.idProducto'     => 'required|exists:producto,id',
            'items.*.cantidad'       => 'required|integer|min:1|max:999999',
            'items.*.precioUnitario' => 'required|numeric|min:0|max:99999999.99',
            'items.*.porcentaje_iva' => 'nullable|numeric|min:0|max:100',
        ], $messages);
    }

    /**
     * Verifica que el stock disponible cubra las cantidades totales solicitadas por producto.
     * Lanza ValidationException si algún producto no tiene stock suficiente.
     */
    private function validarStockDisponible(array $items): void
    {
        $cantidadesPorProducto = [];
        foreach ($items as $item) {
            $prodId = (int) $item['idProducto'];
            $cantidadesPorProducto[$prodId] = ($cantidadesPorProducto[$prodId] ?? 0) + (int) $item['cantidad'];
        }

        $productos = Producto::whereIn('id', array_keys($cantidadesPorProducto))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $erroresStock = [];
        foreach ($cantidadesPorProducto as $prodId => $cantidadSolicitada) {
            $producto = $productos->get($prodId);
            if (!$producto) {
                $erroresStock[] = "El producto seleccionado (#{$prodId}) no existe.";
                continue;
            }

            $stockDisponible = (int) $producto->lotes()
                ->where('cantidad_disponible', '>', 0)
                ->lockForUpdate()
                ->sum('cantidad_disponible');

            $unidad = $producto->unidad ? " {$producto->unidad}" : '';
            if ($stockDisponible <= 0) {
                $erroresStock[] = "El producto \"{$producto->nombre}\" no tiene stock disponible (0{$unidad}).";
            } elseif ($cantidadSolicitada > $stockDisponible) {
                $erroresStock[] = "Stock insuficiente para \"{$producto->nombre}\": intentas vender {$cantidadSolicitada}{$unidad}, pero solo hay {$stockDisponible}{$unidad} disponibles.";
            }
        }

        if (!empty($erroresStock)) {
            throw ValidationException::withMessages(['items' => $erroresStock]);
        }
    }

    /**
     * El IVA de cada ítem no lo decide quien registra la venta: es la tarifa asignada al
     * producto que esté vigente en la fecha de la venta (la de fecha_vigencia más reciente
     * <= fechaVenta). El porcentaje queda guardado en venta_items.porcentaje_iva, así que
     * un cambio de tarifa posterior no altera las ventas ya registradas. Al editar una venta,
     * los productos que ya estaban en ella conservan el IVA con que se vendieron.
     */
    private function fijarIvaDeProductos(Request $request, ?Venta $venta = null): void
    {
        $ivaOriginal = $venta ? $venta->items->pluck('porcentaje_iva', 'idProducto')->all() : [];
        $ivaProducto = Producto::ivasEnFecha(
            collect($request->items)->pluck('idProducto'),
            $request->input('fechaVenta') ?: today()
        );

        $items = [];
        foreach ($request->items as $k => $item) {
            $id = $item['idProducto'] ?? null;
            $item['porcentaje_iva'] = (float) ($ivaOriginal[$id] ?? $ivaProducto[$id] ?? 0);
            $items[$k] = $item;
        }
        $request->merge(['items' => $items]);
    }

    public function store(Request $request)
    {
        $this->soloOperativo();
        $this->validarDatosVenta($request);
        $this->fijarIvaDeProductos($request);

        $ventaCreada = null;

        DB::transaction(function () use ($request, &$ventaCreada) {
            $this->validarStockDisponible($request->items);

            $totalSubtotal = 0;
            $totalIva      = 0;
            $totalGeneral  = 0;
            $itemsData     = [];

            foreach ($request->items as $item) {
                $cantidad       = (int) $item['cantidad'];
                $precioUnitario = (float) $item['precioUnitario'];
                $porcentajeIva  = isset($item['porcentaje_iva']) && $item['porcentaje_iva'] !== '' ? (float) $item['porcentaje_iva'] : 0.0;

                $baseNeto       = round($cantidad * $precioUnitario, 2);
                $valorIva       = round($baseNeto * ($porcentajeIva / 100), 2);
                $subtotalLinea  = round($baseNeto + $valorIva, 2);

                $totalSubtotal += $baseNeto;
                $totalIva      += $valorIva;
                $totalGeneral  += $subtotalLinea;

                $itemsData[] = [
                    'idProducto'     => $item['idProducto'],
                    'cantidad'       => $cantidad,
                    'precioUnitario' => $precioUnitario,
                    'porcentaje_iva' => $porcentajeIva,
                    'valor_iva'      => $valorIva,
                    'subtotal'       => $subtotalLinea,
                ];

                $producto = Producto::find($item['idProducto']);
                if ($producto) {
                    if (!$this->descontarStockFefo($producto, $cantidad, 'Venta - ' . ($request->cliente ?: 'Sin nombre'))) {
                        throw ValidationException::withMessages([
                            'items' => ["Stock insuficiente para \"{$producto->nombre}\"."],
                        ]);
                    }
                    \App\Services\OrdenPedidoService::verificarYGenerarAutomaticamente($producto, auth()->id());
                }
            }

            $venta = Venta::create([
                'fechaVenta'    => $request->fechaVenta,
                'cliente'       => $request->cliente,
                'observaciones' => $request->observaciones,
                'subtotal'      => $totalSubtotal,
                'iva'           => $totalIva,
                'total'         => $totalGeneral,
                'idUsuario'     => auth()->id(),
            ]);

            $ventaCreada = $venta;

            foreach ($itemsData as $item) {
                $item['venta_id'] = $venta->id;
                VentaItem::create($item);
            }
        });

        LogAuditoria::registrar('Ventas', 'Creación', "Se registró una nueva venta al cliente: " . ($request->cliente ?: 'Sin nombre'));

        return redirect()->route('operativo.ventas.index')
                         ->with('success', 'Venta registrada correctamente.')
                         ->with('venta_creada_id', $ventaCreada?->id);
    }

    public function update(Request $request, Venta $venta)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $venta->idUsuario !== auth()->id()) {
            abort(403, 'No tienes permiso para modificar esta venta.');
        }

        $this->validarDatosVenta($request);

        $this->fijarIvaDeProductos($request, $venta);

        DB::transaction(function () use ($request, $venta) {
            foreach ($venta->items as $item) {
                $producto = Producto::find($item->idProducto);
                if ($producto) {
                    $this->revertirStockFefo($producto, $item->cantidad, 'Reverso de venta (edición)');
                }
            }

            $this->validarStockDisponible($request->items);

            $venta->items()->delete();
            $totalSubtotal = 0;
            $totalIva      = 0;
            $totalGeneral  = 0;

            foreach ($request->items as $item) {
                $cantidad       = (int) $item['cantidad'];
                $precioUnitario = (float) $item['precioUnitario'];
                $porcentajeIva  = isset($item['porcentaje_iva']) && $item['porcentaje_iva'] !== '' ? (float) $item['porcentaje_iva'] : 0.0;

                $baseNeto       = round($cantidad * $precioUnitario, 2);
                $valorIva       = round($baseNeto * ($porcentajeIva / 100), 2);
                $subtotalLinea  = round($baseNeto + $valorIva, 2);

                $totalSubtotal += $baseNeto;
                $totalIva      += $valorIva;
                $totalGeneral  += $subtotalLinea;

                VentaItem::create([
                    'venta_id'       => $venta->id,
                    'idProducto'     => $item['idProducto'],
                    'cantidad'       => $cantidad,
                    'precioUnitario' => $precioUnitario,
                    'porcentaje_iva' => $porcentajeIva,
                    'valor_iva'      => $valorIva,
                    'subtotal'       => $subtotalLinea,
                ]);

                $producto = Producto::find($item['idProducto']);
                if ($producto) {
                    if (!$this->descontarStockFefo($producto, $cantidad, 'Venta (edición) - ' . ($request->cliente ?: 'Sin nombre'))) {
                        throw ValidationException::withMessages([
                            'items' => ["Stock insuficiente para \"{$producto->nombre}\"."],
                        ]);
                    }
                    \App\Services\OrdenPedidoService::verificarYGenerarAutomaticamente($producto, auth()->id());
                }
            }

            $venta->update([
                'fechaVenta'    => $request->fechaVenta,
                'cliente'       => $request->cliente,
                'observaciones' => $request->observaciones,
                'subtotal'      => $totalSubtotal,
                'iva'           => $totalIva,
                'total'         => $totalGeneral,
            ]);
        });

        return redirect()->route('operativo.ventas.index')
                         ->with('success', 'Venta actualizada correctamente.');
    }

    public function destroy(Venta $venta)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $venta->idUsuario !== auth()->id()) {
            abort(403, 'No tienes permiso para anular esta venta.');
        }

        DB::transaction(function () use ($venta) {
            foreach ($venta->items as $item) {
                $producto = Producto::find($item->idProducto);
                if ($producto) {
                    $this->revertirStockFefo($producto, $item->cantidad, 'Reverso de venta (eliminación)');
                }
            }
            $venta->delete();
        });

        return redirect()->route('operativo.ventas.index')
                         ->with('success', 'Venta eliminada y stock revertido.');
    }

    public function precioProducto(Producto $producto)
    {
        $this->soloOperativo();
        return response()->json(['precio' => $producto->precio ?? 0]);
    }

    public function facturaPos(Venta $venta, Request $request)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $venta->idUsuario !== auth()->id()) {
            abort(403, 'No tienes permiso para ver esta factura.');
        }

        $venta->load(['items.producto.proveedor', 'usuario']);

        $empresa = [
            'nombre'     => 'ZAJUNA CAMPO',
            'subtitulo'  => 'SENA - Centro Agropecuario de Buga',
            'nit'        => 'NIT: 899.999.034-1',
            'direccion'  => 'Km 1 Vía Buga - Tuluá',
            'telefono'   => 'Tel: (602) 237 0000',
            'ciudad'     => 'Buga, Valle del Cauca - Colombia',
            'regimen'    => 'Documento Equivalente POS / Control Interno',
        ];

        $logoSenaFile = public_path('img/logo-sena.png');
        $logoZajunaFile = public_path('img/logo-zajuna-campo.png');

        $logoSena = file_exists($logoSenaFile)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoSenaFile))
            : null;

        $logoZajuna = file_exists($logoZajunaFile)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoZajunaFile))
            : null;

        if ($request->boolean('pdf') || $request->query('formato') === 'pdf') {
            $altoEstimado = max(420, 260 + ($venta->items->count() * 40) + ($venta->observaciones ? 35 : 0));
            $pdf = Pdf::loadView('superadmin.ventas.factura_pos_pdf', compact('venta', 'empresa', 'logoSena', 'logoZajuna'))
                ->setPaper([0, 0, 226.77, $altoEstimado], 'portrait');
            return $pdf->stream("factura-pos-{$venta->id}.pdf");
        }

        return view('superadmin.ventas.factura_pos', compact('venta', 'empresa', 'logoSena', 'logoZajuna'));
    }
}
