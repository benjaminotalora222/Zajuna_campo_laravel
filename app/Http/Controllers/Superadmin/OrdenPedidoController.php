<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\LogAuditoria;
use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\NotificacionProveedor;
use App\Models\OrdenPedido;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\OrdenPedidoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrdenPedidoProveedorMail;

class OrdenPedidoController extends Controller
{
    private function verificarAcceso(): void
    {
        $roleId = (int) auth()->user()->role_id;
        if ($roleId !== 1) {
            abort(403, 'Acceso denegado al módulo de órdenes de pedido. Solo disponible para superadministradores.');
        }
    }

    public function index(Request $request)
    {
        $this->verificarAcceso();

        $userId = auth()->user()->role_id === 2 ? auth()->id() : null;

        $query = OrdenPedido::with(['proveedor', 'producto', 'user'])->latest();

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('numero_orden', 'like', "%{$search}%")
                  ->orWhere('correo_destino', 'like', "%{$search}%")
                  ->orWhereHas('proveedor', fn($p) => $p->where('nombre', 'like', "%{$search}%"))
                  ->orWhereHas('producto', fn($pr) => $pr->where('nombre', 'like', "%{$search}%"));
            });
        }

        if ($estado = $request->input('estado')) {
            $query->where('estado', $estado);
        }

        if ($proveedorId = $request->input('proveedor_id')) {
            $query->where('proveedor_id', $proveedorId);
        }

        $ordenes = $query->paginate(12)->withQueryString();
        $proveedores = Proveedor::orderBy('nombre')->get();

        // Productos actualmente con stock bajo o agotado para sugerir generación rápida
        $productosStockBajo = Producto::with(['lotes', 'proveedor'])
            ->where('activo', true)
            ->whereNotNull('stockMinimo')
            ->where('stockMinimo', '>', 0)
            ->get()
            ->filter(fn($p) => $p->stock_calculado <= $p->stockMinimo)
            ->values();

        $stats = [
            'total_ordenes'   => OrdenPedido::when($userId, fn($q) => $q->where('user_id', $userId))->count(),
            'enviadas'        => OrdenPedido::when($userId, fn($q) => $q->where('user_id', $userId))->where('estado', 'enviada')->count(),
            'recibidas'       => OrdenPedido::when($userId, fn($q) => $q->where('user_id', $userId))->where('estado', 'recibida')->count(),
            'productos_alerta'=> $productosStockBajo->count(),
        ];

        return view('superadmin.ordenes.index', compact('ordenes', 'proveedores', 'productosStockBajo', 'stats'));
    }

    public function store(Request $request)
    {
        $this->verificarAcceso();

        $request->validate([
            'producto_id'         => 'required|exists:producto,id',
            'cantidad_solicitada' => 'required|integer|min:1|max:99999',
            'observaciones'       => 'nullable|string|max:500',
        ], [
            'producto_id.required'         => 'Debes seleccionar un producto.',
            'cantidad_solicitada.required' => 'La cantidad a pedir es obligatoria.',
            'cantidad_solicitada.min'      => 'La cantidad mínima a pedir es 1 unidad.',
        ]);

        $producto = Producto::with(['lotes', 'proveedor'])->findOrFail($request->producto_id);

        if (!$producto->proveedor) {
            return back()->with('error', "El producto '{$producto->nombre}' no tiene un proveedor asignado.");
        }

        $orden = OrdenPedidoService::generarOrdenStockMinimo(
            $producto,
            (int) $request->cantidad_solicitada,
            $request->observaciones,
            auth()->id()
        );

        if ($orden->estado !== 'enviada') {
            return redirect()->route('superadmin.ordenes.index')->with('error',
                "La orden de pedido #{$orden->numero_orden} se generó, pero quedó PENDIENTE DE ENVÍO porque no se pudo enviar el correo al proveedor "
                . ($orden->correo_destino ? "({$orden->correo_destino})" : '(no tiene correo registrado)')
                . '. Corrige el correo del proveedor y usa el botón de reenviar.');
        }

        return redirect()->route('superadmin.ordenes.index')
            ->with('success', "Orden de pedido #{$orden->numero_orden} generada y enviada al correo {$orden->correo_destino}.");
    }

    public function reenviar(OrdenPedido $orden)
    {
        $this->verificarAcceso();

        if (auth()->user()->role_id === 2 && $orden->user_id !== auth()->id()) {
            abort(403, 'No tienes permiso para gestionar esta orden.');
        }

        $orden->loadMissing(['proveedor', 'producto']);

        $proveedor = $orden->proveedor;
        $correo = trim((string) ($orden->correo_destino ?: ($proveedor->correo ?? '')));

        if (empty($correo) || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', "El proveedor no tiene un correo electrónico válido configurado.");
        }

        try {
            Mail::to($correo)->send(new OrdenPedidoProveedorMail($orden, $proveedor, $orden->producto, $orden->observaciones));

            $orden->update([
                'fecha_envio'    => now(),
                'correo_destino' => $correo,
                'estado'         => 'enviada',
            ]);

            NotificacionProveedor::create([
                'orden_pedido_id' => $orden->id,
                'proveedor_id'    => $proveedor->id ?? null,
                'asunto'          => "Reenvío Orden de Pedido #{$orden->numero_orden}",
                'correo_destino'  => $correo,
                'mensaje'         => "Reenvío manual de la orden de pedido #{$orden->numero_orden}.",
                'estado_envio'    => 'enviado',
                'fecha_envio'     => now(),
            ]);

            LogAuditoria::registrar(
                'Inventario',
                'Reenvío Orden',
                "Se reenvió la orden de pedido #{$orden->numero_orden} al correo {$correo}."
            );

            return back()->with('success', "Orden de pedido #{$orden->numero_orden} reenviada con éxito a {$correo}.");
        } catch (\Throwable $e) {
            return back()->with('error', "No se pudo reenviar el correo: " . $e->getMessage());
        }
    }

    public function cambiarEstado(Request $request, OrdenPedido $orden)
    {
        $this->verificarAcceso();

        if (auth()->user()->role_id === 2 && $orden->user_id !== auth()->id()) {
            abort(403, 'No tienes permiso para modificar esta orden.');
        }

        $request->validate([
            'estado' => 'required|in:generada,enviada,cancelada',
        ]);

        $anterior = $orden->estado;
        $orden->update(['estado' => $request->estado]);

        LogAuditoria::registrar(
            'Inventario',
            'Estado Orden',
            "Orden de pedido #{$orden->numero_orden} cambió de estado '{$anterior}' a '{$request->estado}'."
        );

        return back()->with('success', "El estado de la orden #{$orden->numero_orden} se actualizó a '{$request->estado}'.");
    }

    /**
     * Consulta una orden (por id o por número) y devuelve sus productos con la
     * cantidad solicitada y la comprada, para la ventana de recepción.
     */
    public function consultar(Request $request)
    {
        $this->verificarAcceso();

        $orden = null;
        if ($request->filled('id')) {
            $orden = OrdenPedido::find((int) $request->input('id'));
        } elseif ($request->filled('numero')) {
            $numero = strtoupper(trim((string) $request->input('numero')));
            $orden = OrdenPedido::whereRaw('UPPER(numero_orden) = ?', [$numero])->first();
        }

        if (!$orden) {
            return response()->json(['ok' => false, 'message' => 'No se encontró ninguna orden de pedido con ese número.'], 404);
        }

        $orden->loadMissing(['proveedor', 'producto', 'receptor']);

        return response()->json([
            'ok'    => true,
            'orden' => [
                'id'              => $orden->id,
                'numero_orden'    => $orden->numero_orden,
                'estado'          => $orden->estado,
                'proveedor'       => $orden->proveedor?->nombre,
                'fecha_emision'   => ($orden->fecha_generacion ?? $orden->created_at)?->format('d/m/Y'),
                'fecha_recepcion' => $orden->fecha_recepcion?->format('d/m/Y'),
                'recibido_por'    => $orden->receptor?->name,
                'puede_recibir'   => !in_array($orden->estado, ['recibida', 'cancelada'], true),
                'url_recibir'     => route('superadmin.ordenes.recibir', $orden),
            ],
            'items' => $orden->itemsRecepcion(),
        ]);
    }

    /** Reglas comunes de validación de una recepción. */
    private function validarRecepcion(Request $request, bool $variasOrdenes = false): array
    {
        return $request->validate(array_filter([
            'fecha_recepcion'           => 'required|date|before_or_equal:today',
            'items'                     => 'required|array|min:1',
            'items.*.orden_id'          => $variasOrdenes ? 'required|integer' : null,
            'items.*.producto_id'       => 'required|integer',
            'items.*.cantidad_comprada' => 'required|integer|min:0|max:9999999',
        ]), [
            'fecha_recepcion.required'           => 'La fecha de recepción es obligatoria.',
            'fecha_recepcion.before_or_equal'    => 'La fecha de recepción no puede ser futura.',
            'items.*.cantidad_comprada.required' => 'Indica la cantidad de entrada de cada producto (0 si no llegó).',
            'items.*.cantidad_comprada.integer'  => 'La cantidad de entrada debe ser un número entero.',
            'items.*.cantidad_comprada.min'      => 'La cantidad de entrada no puede ser negativa.',
        ]);
    }

    /**
     * Guarda lo comprado de una orden, lo ingresa al inventario y la marca recibida.
     * La cantidad solicitada siempre sale de la orden guardada (no se edita).
     *
     * @param array<int,int> $compradas producto_id => cantidad comprada
     * @return array{solicitado:int, comprado:int}
     */
    private function procesarRecepcion(OrdenPedido $orden, array $compradas, string $fecha): array
    {
        $items = $orden->itemsRecepcion();
        foreach ($items as $it) {
            if (!array_key_exists($it['producto_id'], $compradas)) {
                throw ValidationException::withMessages(['items' => "Falta la cantidad de entrada de {$it['nombre']} (orden #{$orden->numero_orden})."]);
            }
            if (!$it['producto_existe'] && $compradas[$it['producto_id']] > 0) {
                throw ValidationException::withMessages(['items' =>
                    "El producto \"{$it['nombre']}\" de la orden #{$orden->numero_orden} fue eliminado del sistema; no se le puede dar entrada. "
                    . 'Deja su cantidad en 0 o cancela la orden.']);
            }
        }

        $detalles = is_array($orden->detalles) && count($orden->detalles) ? $orden->detalles : [];
        $totalComprado = 0;

        foreach ($items as $idx => $it) {
            $cantidad = $compradas[$it['producto_id']];
            $totalComprado += $cantidad;

            if (isset($detalles[$idx])) {
                $detalles[$idx]['cantidad_comprada'] = $cantidad;
            } else {
                $detalles[$idx] = [
                    'producto_id'       => $it['producto_id'],
                    'nombre'            => $it['nombre'],
                    'unidad'            => $it['unidad'],
                    'cantidad'          => $it['cantidad_solicitada'],
                    'cantidad_comprada' => $cantidad,
                ];
            }

            if ($cantidad > 0 && $it['producto_id']) {
                $lote = Lote::create([
                    'producto_id'         => $it['producto_id'],
                    'cantidad_inicial'    => $cantidad,
                    'cantidad_disponible' => $cantidad,
                    'fecha_entrada'       => $fecha,
                    'notas'               => "Recepción orden #{$orden->numero_orden}",
                ]);

                MovimientoInventario::create([
                    'producto_id'     => $it['producto_id'],
                    'lote_id'         => $lote->id,
                    'user_id'         => auth()->id(),
                    'tipo'            => 'entrada',
                    'cantidad'        => $cantidad,
                    'motivo'          => "Recepción orden de pedido #{$orden->numero_orden}",
                    'fechaMovimiento' => now(),
                ]);
            }
        }

        $orden->update([
            'detalles'          => array_values($detalles),
            'cantidad_comprada' => $totalComprado,
            'estado'            => 'recibida',
            'fecha_recepcion'   => $fecha,
            'recibido_por'      => auth()->id(),
        ]);

        $solicitado = array_sum(array_column($items, 'cantidad_solicitada'));

        LogAuditoria::registrar('Inventario', 'Recepción Orden',
            "Se recibió la orden #{$orden->numero_orden}: solicitado {$solicitado}, comprado {$totalComprado}. Se ingresó al inventario.");

        return ['solicitado' => $solicitado, 'comprado' => $totalComprado];
    }

    /**
     * Registra la recepción de una orden: guarda la cantidad comprada de cada producto y
     * la ingresa al inventario. La cantidad solicitada no se modifica (se toma de la orden).
     */
    public function recibir(Request $request, OrdenPedido $orden)
    {
        $this->verificarAcceso();

        if (in_array($orden->estado, ['recibida', 'cancelada'], true)) {
            return back()->with('error', "La orden #{$orden->numero_orden} ya está {$orden->estado} y no se puede recibir de nuevo.");
        }

        $data = $this->validarRecepcion($request);

        $compradas = [];
        foreach ($data['items'] as $it) {
            $compradas[(int) $it['producto_id']] = (int) $it['cantidad_comprada'];
        }
        if (array_sum($compradas) <= 0) {
            throw ValidationException::withMessages(['items' => 'Debes registrar al menos una unidad comprada. Si no llegó nada, cancela la orden.']);
        }

        $r = DB::transaction(fn () => $this->procesarRecepcion($orden, $compradas, $data['fecha_recepcion']));

        $msg = "Orden #{$orden->numero_orden} recibida. Se ingresaron {$r['comprado']} unidades al inventario";
        $msg .= $r['comprado'] < $r['solicitado'] ? " (faltaron " . ($r['solicitado'] - $r['comprado']) . " de las {$r['solicitado']} solicitadas)." : '.';

        $destino = $request->input('volver') === 'movimientos' ? 'superadmin.movimientos.index' : 'superadmin.ordenes.index';

        return redirect()->route($destino)->with('success', $msg);
    }

    /**
     * Órdenes pendientes de un proveedor con todos sus productos, para traerlos por defecto
     * en la entrada de Movimientos.
     */
    public function pendientesProveedor(Request $request)
    {
        $this->verificarAcceso();

        $proveedor = Proveedor::find((int) $request->input('proveedor_id'));
        if (!$proveedor) {
            return response()->json(['ok' => false, 'message' => 'Proveedor no encontrado.'], 404);
        }

        $ordenes = OrdenPedido::with('producto')
            ->where('proveedor_id', $proveedor->id)
            ->whereIn('estado', ['generada', 'enviada'])
            ->orderBy('created_at')
            ->get();

        $items = [];
        foreach ($ordenes as $orden) {
            foreach ($orden->itemsRecepcion() as $it) {
                $items[] = $it + [
                    'orden_id'     => $orden->id,
                    'numero_orden' => $orden->numero_orden,
                ];
            }
        }

        return response()->json([
            'ok'        => true,
            'proveedor' => $proveedor->nombre,
            'ordenes'   => $ordenes->count(),
            'items'     => $items,
        ]);
    }

    /**
     * Recibe a la vez varias órdenes (por ejemplo, todas las de un proveedor).
     * Las órdenes cuyos productos queden todos en 0 siguen pendientes.
     */
    public function recibirVarias(Request $request)
    {
        $this->verificarAcceso();

        $data = $this->validarRecepcion($request, true);

        // Agrupar cantidades por orden
        $porOrden = [];
        foreach ($data['items'] as $it) {
            $porOrden[(int) $it['orden_id']][(int) $it['producto_id']] = (int) $it['cantidad_comprada'];
        }

        $porOrden = array_filter($porOrden, fn ($c) => array_sum($c) > 0);
        if (!$porOrden) {
            throw ValidationException::withMessages(['items' => 'Debes registrar al menos una unidad de entrada.']);
        }

        $ordenes = OrdenPedido::whereIn('id', array_keys($porOrden))->get()->keyBy('id');
        foreach (array_keys($porOrden) as $id) {
            $orden = $ordenes->get($id);
            if (!$orden || in_array($orden->estado, ['recibida', 'cancelada'], true)) {
                throw ValidationException::withMessages(['items' => 'Una de las órdenes ya no está pendiente. Recarga la página e intenta de nuevo.']);
            }
        }

        $totales = DB::transaction(function () use ($porOrden, $ordenes, $data) {
            $sol = 0; $com = 0;
            foreach ($porOrden as $id => $compradas) {
                $r = $this->procesarRecepcion($ordenes->get($id), $compradas, $data['fecha_recepcion']);
                $sol += $r['solicitado'];
                $com += $r['comprado'];
            }
            return ['solicitado' => $sol, 'comprado' => $com];
        });

        $n = count($porOrden);
        $msg = "Se recibieron {$n} " . ($n === 1 ? 'orden' : 'órdenes') . " e ingresaron {$totales['comprado']} unidades al inventario";
        $msg .= $totales['comprado'] < $totales['solicitado'] ? " (faltaron " . ($totales['solicitado'] - $totales['comprado']) . ")." : '.';

        return redirect()->route('superadmin.movimientos.index')->with('success', $msg);
    }

    public function revisarStockMinimo()
    {
        $this->verificarAcceso();

        $ordenes = OrdenPedidoService::revisarTodosProductosStockMinimo(auth()->id());
        $count = count($ordenes);

        if ($count === 0) {
            return back()->with('info', "No se encontraron productos en nivel crítico de stock que requieran órdenes nuevas.");
        }

        $pendientes = collect($ordenes)->filter(fn($o) => $o && $o->estado !== 'enviada')->count();
        if ($pendientes > 0) {
            return back()->with('error', "Se generaron {$count} órdenes de pedido, pero {$pendientes} quedaron PENDIENTES DE ENVÍO porque no se pudo enviar el correo al proveedor. Revisa el correo de esos proveedores y reenvíalas.");
        }

        return back()->with('success', "Se generaron y enviaron {$count} órdenes de pedido a los proveedores por stock mínimo.");
    }
}

