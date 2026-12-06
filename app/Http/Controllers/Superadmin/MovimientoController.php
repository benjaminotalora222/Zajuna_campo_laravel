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

    /** Entrada manual: crea un lote nuevo del producto con la cantidad indicada. */
    public function registrarEntrada(Request $request)
    {
        $this->soloSuperadmin();

        $data = $request->validate([
            'producto_id'       => 'required|exists:producto,id',
            'cantidad'          => 'required|integer|min:1|max:9999999',
            'fecha_entrada'     => 'required|date|before_or_equal:today',
            'fecha_vencimiento' => 'nullable|date|after:today|after_or_equal:fecha_entrada',
            'notas'             => 'nullable|string|max:500',
        ], [
            'producto_id.required'             => 'Selecciona el producto.',
            'cantidad.required'                => 'La cantidad de entrada es obligatoria.',
            'cantidad.min'                     => 'La cantidad de entrada debe ser mayor a 0.',
            'cantidad.max'                     => 'La cantidad no puede superar 9.999.999 unidades.',
            'fecha_entrada.required'           => 'La fecha de entrada es obligatoria.',
            'fecha_entrada.before_or_equal'    => 'La fecha de entrada no puede ser futura.',
            'fecha_vencimiento.after'          => 'La fecha de vencimiento debe ser posterior a hoy.',
            'fecha_vencimiento.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a la de entrada.',
        ]);

        $producto = Producto::findOrFail($data['producto_id']);

        DB::transaction(function () use ($producto, $data) {
            $lote = Lote::create([
                'producto_id'         => $producto->id,
                'cantidad_inicial'    => $data['cantidad'],
                'cantidad_disponible' => $data['cantidad'],
                'fecha_entrada'       => $data['fecha_entrada'],
                'fecha_vencimiento'   => $data['fecha_vencimiento'] ?? null,
                'notas'               => $data['notas'] ?? 'Entrada manual',
            ]);

            MovimientoInventario::create([
                'producto_id'     => $producto->id,
                'lote_id'         => $lote->id,
                'user_id'         => auth()->id(),
                'tipo'            => 'entrada',
                'cantidad'        => $data['cantidad'],
                'motivo'          => $data['notas'] ?? 'Entrada manual',
                'fechaMovimiento' => now(),
            ]);

            LogAuditoria::registrar('Inventario', 'Entrada',
                "Entrada manual de {$data['cantidad']} {$producto->unidad} de {$producto->nombre} (lote #{$lote->id}).");
        });

        return redirect()->route('superadmin.movimientos.index')
            ->with('success', "Entrada de {$data['cantidad']} {$producto->unidad} de {$producto->nombre} registrada.");
    }

    /** Salida: descuenta del stock por lotes (los que vencen primero). */
    public function registrarSalida(Request $request)
    {
        $this->soloSuperadmin();

        $data = $request->validate([
            'producto_id'    => 'required|exists:producto,id',
            'cantidad'       => 'required|integer|min:1|max:9999999',
            'motivo'         => 'required|string|in:venta,vencido,merma,consumo_interno,ajuste,otro',
            'motivo_detalle' => 'nullable|string|max:200',
        ], [
            'producto_id.required' => 'Selecciona el producto.',
            'cantidad.required'    => 'La cantidad de salida es obligatoria.',
            'cantidad.min'         => 'La cantidad de salida debe ser mayor a 0.',
            'motivo.required'      => 'Selecciona el motivo de la salida.',
            'motivo.in'            => 'El motivo de salida no es válido.',
        ]);

        $producto = Producto::findOrFail($data['producto_id']);

        try {
            $resultado = DB::transaction(fn () => $this->procesarSalida(
                $producto,
                (int) $data['cantidad'],
                $data['motivo'],
                $data['motivo_detalle'] ?? null
            ));
        } catch (\Exception $e) {
            return back()->withErrors(['cantidad' => $e->getMessage()])->withInput()->with('modal', 'salida');
        }

        return redirect()->route('superadmin.movimientos.index')
            ->with('success', "Salida de {$resultado['cantidad']} {$producto->unidad} de {$producto->nombre} registrada. Stock actual: {$resultado['nuevo_stock']}.");
    }
}
