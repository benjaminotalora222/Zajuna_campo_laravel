<?php

namespace App\Http\Controllers\Superadmin;

use App\Models\LogAuditoria;
use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\OrdenPedido;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Submódulo "Movimientos" de Productos: entradas (manuales o desde orden de compra)
 * y salidas de inventario en una sola pantalla.
 *
 * Extiende InventarioController para reutilizar la lógica de salidas por lotes (FEFO).
 */
class MovimientoController extends InventarioController
{
    private function soloSuperadmin(): void
    {
        if ((int) auth()->user()->role_id !== 1) abort(403);
    }

    public function index(Request $request)
    {
        $this->soloSuperadmin();

        $query = MovimientoInventario::with(['producto', 'lote', 'usuario'])
            ->orderByDesc('fechaMovimiento')
            ->orderByDesc('id');

        if (in_array($request->input('tipo'), ['entrada', 'salida'], true)) {
            $query->where('tipo', $request->input('tipo'));
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('producto', fn ($p) => $p->where('nombre', 'like', "%{$search}%"))
                  ->orWhere('motivo', 'like', "%{$search}%");
            });
        }
        if ($desde = $request->input('desde')) {
            $query->whereDate('fechaMovimiento', '>=', $desde);
        }
        if ($hasta = $request->input('hasta')) {
            $query->whereDate('fechaMovimiento', '<=', $hasta);
        }

        $movimientos = $query->paginate(15)->withQueryString();

        $inicioMes = now()->startOfMonth();
        $stats = [
            'entradas_mes'  => (int) MovimientoInventario::where('tipo', 'entrada')->where('fechaMovimiento', '>=', $inicioMes)->sum('cantidad'),
            'salidas_mes'   => (int) MovimientoInventario::where('tipo', 'salida')->where('fechaMovimiento', '>=', $inicioMes)->sum('cantidad'),
            'movimientos_hoy' => MovimientoInventario::whereDate('fechaMovimiento', today())->count(),
            'ordenes_pendientes' => OrdenPedido::whereIn('estado', ['generada', 'enviada'])->count(),
        ];

        $productos = Producto::with(['lotes', 'categoriaRelacion', 'proveedor'])
            ->where('activo', true)
            ->orderBy('nombre')
            ->get()
            ->map(fn ($p) => [
                'id'     => $p->id,
                'nombre' => $p->nombre,
                'unidad' => $p->unidad,
                'stock'  => $p->stock_calculado,
                'minimo' => $p->stockMinimo,
                'categoria' => $p->categoriaRelacion->nombre ?? $p->categoria,
                'imagen' => $p->imagen ? Storage::url($p->imagen) : null,
                'proveedor' => $p->proveedor->nombre ?? null,
            ])
            ->values();

        $ordenesPendientes = OrdenPedido::with(['proveedor', 'producto'])
            ->whereIn('estado', ['generada', 'enviada'])
            ->latest()
            ->get();

        // Sugerencias del buscador de la entrada: primero proveedores (traen todas sus órdenes
        // pendientes), luego cada orden por número
        $sugerenciasOrden = $ordenesPendientes
            ->filter(fn ($o) => $o->proveedor)
            ->groupBy('proveedor_id')
            ->map(fn ($grupo) => [
                'tipo'    => 'proveedor',
                'id'      => $grupo->first()->proveedor_id,
                'titulo'  => $grupo->first()->proveedor->nombre,
                'detalle' => $grupo->count() . ' ' . ($grupo->count() === 1 ? 'orden pendiente' : 'órdenes pendientes'),
            ])
            ->values()
            ->concat($ordenesPendientes->map(fn ($o) => [
                'tipo'    => 'orden',
                'id'      => $o->id,
                'titulo'  => $o->numero_orden,
                'detalle' => trim(($o->proveedor?->nombre ?? 'Sin proveedor') . ' · ' . ($o->producto?->nombre ?? ($o->detalles[0]['nombre'] ?? ''))),
            ]))
            ->values();

        return view('superadmin.movimientos.index', compact('movimientos', 'stats', 'productos', 'ordenesPendientes', 'sugerenciasOrden'));
    }

    /** Entrada manual: crea lotes nuevos para uno o varios productos indicados. */
    public function registrarEntrada(Request $request)
    {
        $this->soloSuperadmin();

        if (!$request->has('items') && $request->filled('producto_id')) {
            $request->merge([
                'items' => [[
                    'producto_id'       => $request->input('producto_id'),
                    'cantidad'          => $request->input('cantidad'),
                    'fecha_vencimiento' => $request->input('fecha_vencimiento'),
                ]],
            ]);
        }

        $data = $request->validate([
            'fecha_entrada'             => 'required|date|before_or_equal:today',
            'notas'                     => 'nullable|string|max:500',
            'items'                     => 'required|array|min:1',
            'items.*.producto_id'       => 'required|exists:producto,id',
            'items.*.cantidad'          => 'required|integer|min:1|max:9999999',
            'items.*.fecha_vencimiento' => 'nullable|date|after:today|after_or_equal:fecha_entrada',
        ], [
            'items.required'                           => 'Agrega al menos un producto para registrar la entrada.',
            'items.min'                                => 'Agrega al menos un producto para registrar la entrada.',
            'items.*.producto_id.required'             => 'Selecciona el producto.',
            'items.*.producto_id.exists'               => 'Uno de los productos seleccionados no existe.',
            'items.*.cantidad.required'                => 'La cantidad de entrada es obligatoria.',
            'items.*.cantidad.integer'                 => 'La cantidad debe ser un número entero.',
            'items.*.cantidad.min'                     => 'La cantidad de entrada debe ser mayor a 0.',
            'items.*.cantidad.max'                     => 'La cantidad no puede superar 9.999.999 unidades.',
            'fecha_entrada.required'                   => 'La fecha de entrada es obligatoria.',
            'fecha_entrada.before_or_equal'            => 'La fecha de entrada no puede ser futura.',
            'items.*.fecha_vencimiento.after'          => 'La fecha de vencimiento debe ser posterior a hoy.',
            'items.*.fecha_vencimiento.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a la de entrada.',
        ]);

        $productosMap = Producto::whereIn('id', collect($data['items'])->pluck('producto_id')->unique())
            ->get()
            ->keyBy('id');

        $resumen = DB::transaction(function () use ($data, $productosMap) {
            $totalUnidades = 0;
            $primerProducto = null;
            $primeraCantidad = 0;
            $productosContados = [];

            foreach ($data['items'] as $item) {
                $producto = $productosMap->get((int) $item['producto_id']);
                if (!$producto) continue;

                $cantidad = (int) $item['cantidad'];
                $notaTexto = !empty($data['notas']) ? $data['notas'] : 'Entrada manual';

                $lote = Lote::create([
                    'producto_id'         => $producto->id,
                    'cantidad_inicial'    => $cantidad,
                    'cantidad_disponible' => $cantidad,
                    'fecha_entrada'       => $data['fecha_entrada'],
                    'fecha_vencimiento'   => $item['fecha_vencimiento'] ?? null,
                    'notas'               => $notaTexto,
                ]);

                MovimientoInventario::create([
                    'producto_id'     => $producto->id,
                    'lote_id'         => $lote->id,
                    'user_id'         => auth()->id(),
                    'tipo'            => 'entrada',
                    'cantidad'        => $cantidad,
                    'motivo'          => $notaTexto,
                    'fechaMovimiento' => now(),
                ]);

                LogAuditoria::registrar('Inventario', 'Entrada',
                    "Entrada manual de {$cantidad} {$producto->unidad} de {$producto->nombre} (lote #{$lote->id}).");

                if ($primerProducto === null) {
                    $primerProducto = $producto;
                    $primeraCantidad = $cantidad;
                }
                $productosContados[$producto->id] = true;
                $totalUnidades += $cantidad;
            }

            return [
                'count'           => count($productosContados),
                'filas'           => count($data['items']),
                'total_unidades'  => $totalUnidades,
                'primer_producto' => $primerProducto,
                'primera_cant'    => $primeraCantidad,
            ];
        });

        if ($resumen['filas'] === 1 && $resumen['primer_producto']) {
            $p = $resumen['primer_producto'];
            $mensaje = "Entrada de {$resumen['primera_cant']} {$p->unidad} de {$p->nombre} registrada.";
        } else {
            $mensaje = "Entrada registrada correctamente: {$resumen['filas']} filas de {$resumen['count']} "
                     . ($resumen['count'] === 1 ? 'producto' : 'productos') . " ({$resumen['total_unidades']} unidades en total).";
        }

        return redirect()->route('superadmin.movimientos.index')
            ->with('success', $mensaje);
    }

    /**
     * Salida: descuenta del stock por lotes (los que vencen primero).
     * Acepta varias filas (items[]) en un mismo envío; todas se registran en una sola
     * transacción: si una fila falla (p. ej. stock insuficiente) no se guarda ninguna.
     */
    public function registrarSalida(Request $request)
    {
        $this->soloSuperadmin();

        // Compatibilidad con el formulario anterior de un solo producto
        if (!$request->has('items') && $request->filled('producto_id')) {
            $request->merge([
                'items' => [[
                    'producto_id'    => $request->input('producto_id'),
                    'cantidad'       => $request->input('cantidad'),
                    'motivo'         => $request->input('motivo'),
                    'motivo_detalle' => $request->input('motivo_detalle'),
                ]],
            ]);
        }

        $data = $request->validate([
            'items'                  => 'required|array|min:1',
            'items.*.producto_id'    => 'required|exists:producto,id',
            'items.*.cantidad'       => 'required|integer|min:1|max:9999999',
            'items.*.motivo'         => 'required|string|in:venta,vencido,merma,consumo_interno,ajuste,otro',
            'items.*.motivo_detalle' => 'nullable|string|max:200',
        ], [
            'items.required'               => 'Agrega al menos un producto para registrar la salida.',
            'items.min'                    => 'Agrega al menos un producto para registrar la salida.',
            'items.*.producto_id.required' => 'Selecciona el producto.',
            'items.*.producto_id.exists'   => 'Uno de los productos seleccionados no existe.',
            'items.*.cantidad.required'    => 'La cantidad de salida es obligatoria.',
            'items.*.cantidad.integer'     => 'La cantidad debe ser un número entero.',
            'items.*.cantidad.min'         => 'La cantidad de salida debe ser mayor a 0.',
            'items.*.cantidad.max'         => 'La cantidad no puede superar 9.999.999 unidades.',
            'items.*.motivo.required'      => 'Selecciona el motivo de la salida.',
            'items.*.motivo.in'            => 'El motivo de salida no es válido.',
        ]);

        $productosMap = Producto::whereIn('id', collect($data['items'])->pluck('producto_id')->unique())
            ->get()
            ->keyBy('id');

        try {
            $resumen = DB::transaction(function () use ($data, $productosMap) {
                $total = 0;
                $ultimo = null;
                foreach (array_values($data['items']) as $n => $item) {
                    $producto = $productosMap->get((int) $item['producto_id']);
                    try {
                        $ultimo = $this->procesarSalida(
                            $producto,
                            (int) $item['cantidad'],
                            $item['motivo'],
                            $item['motivo_detalle'] ?? null
                        ) + ['producto' => $producto];
                    } catch (\Exception $e) {
                        throw new \Exception('Fila ' . ($n + 1) . " ({$producto->nombre}): " . $e->getMessage());
                    }
                    $total += (int) $item['cantidad'];
                }
                return ['filas' => count($data['items']), 'total' => $total, 'ultimo' => $ultimo];
            });
        } catch (\Exception $e) {
            return back()->withErrors(['cantidad' => $e->getMessage()])->withInput()->with('modal', 'salida');
        }

        if ($resumen['filas'] === 1) {
            $r = $resumen['ultimo'];
            $p = $r['producto'];
            $mensaje = "Salida de {$r['cantidad']} {$p->unidad} de {$p->nombre} registrada. Stock actual: {$r['nuevo_stock']}.";
        } else {
            $mensaje = "Salida registrada: {$resumen['filas']} filas ({$resumen['total']} unidades en total).";
        }

        return redirect()->route('superadmin.movimientos.index')->with('success', $mensaje);
    }
}
