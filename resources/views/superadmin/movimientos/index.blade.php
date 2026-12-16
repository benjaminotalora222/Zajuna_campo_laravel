@php
    $title = 'Movimientos';
    // Pestaña inicial: la de la URL; si se está filtrando o paginando el historial, el historial
    $pestanaInicial = in_array(request('pestana'), ['registrar', 'ordenes', 'historial'], true)
        ? request('pestana')
        : (request()->hasAny(['search', 'tipo', 'desde', 'hasta', 'page']) ? 'historial' : 'registrar');
@endphp

<x-superadmin-layout :title="$title">
<div class="px-8 py-8 max-w-screen-xl mx-auto" style="color:#1c2b16;"
     x-data="movimientos()" x-init="init()" @keydown.escape.window="cerrar()">

    {{-- ENCABEZADO --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider" style="background:#f3e8ff; color:#71277a;">Productos</span>
            <h1 class="text-2xl font-extrabold leading-tight mt-1">Movimientos de inventario</h1>
            <p class="text-sm mt-1" style="color:#5a5a4f;">Registra entradas (manuales o desde una orden de compra) y salidas de productos.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <button type="button" @click="abrir('entrada')"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm text-white shadow-sm transition hover:opacity-90"
                    style="background:#39a900;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
                Entrada
            </button>
            <button type="button" @click="abrir('salida')"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm text-white shadow-sm transition hover:opacity-90"
                    style="background:#dc2626;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                Salida
            </button>
        </div>
    </div>

    {{-- ALERTAS --}}
    @if(session('success'))
        <div class="mb-6 p-4 rounded-xl flex items-center gap-3 border text-sm font-semibold" style="background:#f0fdf4; border-color:#bbf7d0; color:#166534;">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 p-4 rounded-xl border text-sm font-semibold" style="background:#fef2f2; border-color:#fecaca; color:#991b1b;">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-6 p-4 rounded-xl border text-sm" style="background:#fef2f2; border-color:#fecaca; color:#991b1b;">
            <p class="font-bold mb-1">No se pudo registrar el movimiento:</p>
            <ul class="list-disc pl-5 space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- STATS --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
            <p class="text-xs font-bold uppercase tracking-wider mb-1" style="color:#39a900;">Entradas del mes</p>
            <p class="text-2xl font-extrabold">{{ number_format($stats['entradas_mes'], 0, ',', '.') }}</p>
            <p class="text-xs" style="color:#9a9a8a;">unidades</p>
        </div>
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
            <p class="text-xs font-bold uppercase tracking-wider mb-1" style="color:#dc2626;">Salidas del mes</p>
            <p class="text-2xl font-extrabold">{{ number_format($stats['salidas_mes'], 0, ',', '.') }}</p>
            <p class="text-xs" style="color:#9a9a8a;">unidades</p>
        </div>
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
            <p class="text-xs font-bold uppercase tracking-wider mb-1" style="color:#71277a;">Movimientos hoy</p>
            <p class="text-2xl font-extrabold">{{ $stats['movimientos_hoy'] }}</p>
            <p class="text-xs" style="color:#9a9a8a;">registros</p>
        </div>
        <button type="button" @click="cambiarPestana('ordenes')" class="text-left bg-white rounded-2xl p-4 shadow-sm border border-gray-100 hover:border-purple-200 transition">
            <p class="text-xs font-bold uppercase tracking-wider mb-1" style="color:#d97706;">Órdenes por recibir</p>
            <p class="text-2xl font-extrabold">{{ $stats['ordenes_pendientes'] }}</p>
            <p class="text-xs" style="color:#9a9a8a;">Clic para ver y recibir</p>
        </button>
    </div>

    {{-- PESTAÑAS DEL MÓDULO --}}
    @php
        $pestanas = [
            'registrar' => ['label' => 'Entradas y salidas', 'contador' => null,
                            'icono' => '<path d="M7 17V3M3 7l4-4 4 4M17 7v14M21 17l-4 4-4-4"/>'],
            'ordenes'   => ['label' => 'Órdenes por recibir', 'contador' => $stats['ordenes_pendientes'],
                            'icono' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 15l2 2 4-4"/>'],
            'historial' => ['label' => 'Historial', 'contador' => null,
                            'icono' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>'],
        ];
    @endphp
    <div class="flex flex-wrap gap-1 p-1 rounded-2xl bg-white border border-gray-100 shadow-sm w-fit mb-6">
        @foreach($pestanas as $clave => $pt)
        <button type="button" @click="cambiarPestana('{{ $clave }}')"
                :class="pestana === '{{ $clave }}' ? 'text-white shadow-sm' : 'text-gray-500 hover:text-gray-800 hover:bg-gray-50'"
                :style="pestana === '{{ $clave }}' ? 'background:#71277a;' : ''"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">{!! $pt['icono'] !!}</svg>
            {{ $pt['label'] }}
            @if($pt['contador'])
                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-extrabold"
                      :style="pestana === '{{ $clave }}' ? 'background:rgba(255,255,255,.25); color:white;' : 'background:#fef3c7; color:#92400e;'">{{ $pt['contador'] }}</span>
            @endif
        </button>
        @endforeach
    </div>

    {{-- ══ PESTAÑA: ENTRADAS Y SALIDAS ══ --}}
    <div data-pestana="registrar" :class="{ 'hidden': pestana !== 'registrar' }" class="{{ $pestanaInicial === 'registrar' ? '' : 'hidden' }}">
    {{-- CATÁLOGO: elegir producto y registrar su entrada o salida --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-extrabold">Catálogo de productos</h2>
                <p class="text-xs" style="color:#5a5a4f;">Elige un producto y registra la cantidad que entra o sale.</p>
            </div>
            <div class="relative sm:w-72">
                <input type="text" x-model="busquedaCatalogo" placeholder="Buscar producto, categoría o proveedor..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 max-h-[30rem] overflow-y-auto pr-1">
            <template x-for="p in catalogo" :key="p.id">
                <div class="rounded-2xl border overflow-hidden flex flex-col transition hover:shadow-md" style="border-color:#f3f0e8;">
                    <div class="h-24 flex items-center justify-center" style="background:#f7f5ee;">
                        <template x-if="p.imagen"><img :src="p.imagen" :alt="p.nombre" class="h-full w-full object-cover"></template>
                        <template x-if="!p.imagen"><span class="text-3xl font-extrabold" style="color:#c9c2a8;" x-text="p.nombre.charAt(0).toUpperCase()"></span></template>
                    </div>
                    <div class="p-3 flex-1 flex flex-col">
                        <p class="text-sm font-bold leading-tight" x-text="p.nombre"></p>
                        <p class="text-[11px] mt-0.5" style="color:#9a9a8a;" x-text="p.categoria || ' '"></p>
                        <p class="text-[11px] mt-1 font-semibold flex items-center gap-1" :style="p.proveedor ? 'color:#71277a;' : 'color:#9a9a8a;'" :title="'Proveedor: ' + (p.proveedor || 'sin proveedor')">
                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 9h18l-2 11H5L3 9zM8 9V6a4 4 0 0 1 8 0v3"/></svg>
                            <span class="truncate" x-text="p.proveedor || 'Sin proveedor'"></span>
                        </p>
                        <span class="mt-2 self-start text-[11px] font-bold px-2 py-0.5 rounded-full" :style="estiloStock(p)"
                              x-text="`Stock: ${p.stock} ${p.unidad || ''}`"></span>
                        <div class="grid grid-cols-2 gap-1.5 mt-3">
                            <button type="button" @click="abrirConProducto('entrada', p)"
                                    class="py-1.5 rounded-lg text-xs font-bold text-white hover:opacity-90" style="background:#39a900;">+ Entrada</button>
                            <button type="button" @click="abrirConProducto('salida', p)" :disabled="p.stock <= 0"
                                    :title="p.stock <= 0 ? 'Sin stock para dar salida' : ''"
                                    :class="p.stock <= 0 && 'opacity-40 cursor-not-allowed'"
                                    class="py-1.5 rounded-lg text-xs font-bold text-white hover:opacity-90" style="background:#dc2626;">− Salida</button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
        <p x-show="!catalogo.length" class="py-6 text-center text-sm" style="color:#9a9a8a;">No se encontraron productos.</p>
    </div>

    </div>

    {{-- ══ PESTAÑA: ÓRDENES POR RECIBIR ══ --}}
    <div data-pestana="ordenes" :class="{ 'hidden': pestana !== 'ordenes' }" class="{{ $pestanaInicial === 'ordenes' ? '' : 'hidden' }}">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-4 border-b" style="border-color:#f3f0e8;">
                <div>
                    <h2 class="text-base font-extrabold">Órdenes de compra por recibir</h2>
                    <p class="text-xs" style="color:#5a5a4f;">Cuando llegue el pedido, registra su entrada: los productos y cantidades se cargan solos.</p>
                </div>
                <button type="button" @click="abrir('entrada', 'orden')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-bold text-white hover:opacity-90" style="background:#39a900;">
                    Buscar por proveedor u orden
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-[11px] font-bold uppercase tracking-wider" style="background:#fafafa; color:#9a9a8a;">
                            <th class="px-5 py-3">Orden</th>
                            <th class="px-5 py-3">Proveedor</th>
                            <th class="px-5 py-3">Productos</th>
                            <th class="px-5 py-3">Fecha</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ordenesPendientes as $o)
                        @php $itemsOrden = $o->itemsRecepcion(); $eliminados = collect($itemsOrden)->where('producto_existe', false)->count(); @endphp
                        <tr class="border-t hover:bg-gray-50/60" style="border-color:#f3f0e8;">
                            <td class="px-5 py-3 font-bold font-mono text-xs">{{ $o->numero_orden }}</td>
                            <td class="px-5 py-3 font-semibold">{{ $o->proveedor->nombre ?? 'Sin proveedor' }}</td>
                            <td class="px-5 py-3 text-xs" style="color:#5a5a4f;">
                                @foreach(array_slice($itemsOrden, 0, 3) as $it)
                                    <span class="{{ $it['producto_existe'] ? '' : 'line-through text-gray-400' }}">{{ $it['nombre'] }} ({{ $it['cantidad_solicitada'] }})</span>@if(!$loop->last), @endif
                                @endforeach
                                @if(count($itemsOrden) > 3) <span style="color:#9a9a8a;">y {{ count($itemsOrden) - 3 }} más</span>@endif
                                @if($eliminados)
                                    <span class="ml-1 inline-block text-[10px] font-bold uppercase px-1.5 py-0.5 rounded-full" style="background:#fee2e2; color:#991b1b;">Producto eliminado</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs whitespace-nowrap" style="color:#5a5a4f;">{{ $o->created_at?->locale('es')->isoFormat('D MMM YYYY') }}</td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold" style="background:#fef3c7; color:#92400e;">{{ ucfirst($o->estado) }}</span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <button type="button" @click="recibirOrden({{ $o->id }})"
                                        class="px-3 py-1.5 rounded-lg text-xs font-bold text-white hover:opacity-90 whitespace-nowrap" style="background:#39a900;">
                                    Registrar entrada
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-sm" style="color:#9a9a8a;">No hay órdenes de compra pendientes por recibir.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ══ PESTAÑA: HISTORIAL ══ --}}
    <div data-pestana="historial" :class="{ 'hidden': pestana !== 'historial' }" class="{{ $pestanaInicial === 'historial' ? '' : 'hidden' }}">
    {{-- FILTROS --}}
    <form method="GET" action="{{ route('superadmin.movimientos.index') }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-6 flex flex-wrap gap-3 items-end">
        <input type="hidden" name="pestana" value="historial">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-[11px] font-bold uppercase tracking-wider mb-1" style="color:#9a9a8a;">Buscar</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Producto o motivo..."
                   class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider mb-1" style="color:#9a9a8a;">Tipo</label>
            <select name="tipo" class="px-3 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                <option value="">Todos</option>
                <option value="entrada" @selected(request('tipo') === 'entrada')>Entradas</option>
                <option value="salida" @selected(request('tipo') === 'salida')>Salidas</option>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider mb-1" style="color:#9a9a8a;">Desde</label>
            <input type="date" name="desde" value="{{ request('desde') }}" class="px-3 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase tracking-wider mb-1" style="color:#9a9a8a;">Hasta</label>
            <input type="date" name="hasta" value="{{ request('hasta') }}" class="px-3 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
        </div>
        <button type="submit" class="px-5 py-2.5 rounded-xl font-bold text-sm text-white" style="background:#71277a;">Filtrar</button>
        @if(request()->hasAny(['search', 'tipo', 'desde', 'hasta']))
            <a href="{{ route('superadmin.movimientos.index', ['pestana' => 'historial']) }}" class="px-4 py-2.5 rounded-xl font-bold text-sm border hover:bg-gray-50" style="border-color:#e7e0cc; color:#5a5a4f;">Limpiar</a>
        @endif
    </form>

    {{-- TABLA DE MOVIMIENTOS --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-bold uppercase tracking-wider border-b" style="background:#faf8f2; color:#71277a; border-color:#f3f0e8;">
                        <th class="px-5 py-3.5">Fecha</th>
                        <th class="px-5 py-3.5">Tipo</th>
                        <th class="px-5 py-3.5">Producto</th>
                        <th class="px-5 py-3.5 text-right">Cantidad</th>
                        <th class="px-5 py-3.5">Lote</th>
                        <th class="px-5 py-3.5">Motivo</th>
                        <th class="px-5 py-3.5">Usuario</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($movimientos as $m)
                    <tr class="border-t hover:bg-gray-50/70" style="border-color:#f3f0e8;">
                        <td class="px-5 py-3.5 text-xs" style="color:#5a5a4f;">
                            <div class="font-semibold">{{ $m->fechaMovimiento?->format('d/m/Y') }}</div>
                            <div class="text-[11px] text-gray-400">{{ $m->fechaMovimiento?->format('h:i A') }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            @if($m->tipo === 'entrada')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold" style="background:#dcfce7; color:#166534;">↓ Entrada</span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold" style="background:#fee2e2; color:#991b1b;">↑ Salida</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 font-bold">
                            @if($m->producto)
                                <a href="{{ route('superadmin.inventario.show', $m->producto) }}" class="hover:underline">{{ $m->producto->nombre }}</a>
                            @else
                                <span class="text-gray-400">Producto eliminado</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right font-extrabold" style="color:{{ $m->tipo === 'entrada' ? '#166534' : '#991b1b' }};">
                            {{ $m->tipo === 'entrada' ? '+' : '−' }}{{ number_format($m->cantidad, 0, ',', '.') }}
                            <span class="text-[11px] font-semibold text-gray-400">{{ $m->producto?->unidad }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-xs font-mono" style="color:#5a5a4f;">{{ $m->lote_id ? '#' . $m->lote_id : '—' }}</td>
                        <td class="px-5 py-3.5 text-xs max-w-[260px]" style="color:#5a5a4f;">{{ $m->motivo ?: '—' }}</td>
                        <td class="px-5 py-3.5 text-xs" style="color:#5a5a4f;">{{ $m->usuario?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-14 text-center text-sm" style="color:#9a9a8a;">No hay movimientos registrados con estos filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($movimientos->hasPages())
            <div class="p-4 border-t" style="border-color:#f3f0e8;">{{ $movimientos->appends(['pestana' => 'historial'])->links() }}</div>
        @endif
    </div>

    </div>

    {{-- ══ MODAL ENTRADA ══════════════════════════════════════════ --}}
    <div x-show="modal === 'entrada'" x-cloak x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm" style="background:rgba(28,43,22,.55);"
         @click.self="cerrar()">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-3xl max-h-[92vh] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between px-7 py-5 border-b shrink-0" style="border-color:#f3f0e8; background:#f0fdf4;">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background:#dcfce7; color:#166534;">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-extrabold">Registrar entrada</h3>
                        <p class="text-xs" style="color:#5a5a4f;">Ingreso de productos al inventario.</p>
                    </div>
                </div>
                <button type="button" @click="cerrar()" class="w-9 h-9 rounded-xl flex items-center justify-center hover:bg-white text-gray-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Pestañas: desde orden de compra / manual --}}
            <div class="px-7 pt-5 shrink-0">
                <div class="flex gap-1 p-1 rounded-xl bg-gray-100 w-fit">
                    <button type="button" @click="origen = 'orden'"
                            :class="origen === 'orden' ? 'bg-white shadow-xs font-bold text-gray-900' : 'text-gray-500 font-semibold'"
                            class="px-4 py-2 rounded-lg text-sm transition">Desde orden de compra</button>
                    <button type="button" @click="origen = 'manual'"
                            :class="origen === 'manual' ? 'bg-white shadow-xs font-bold text-gray-900' : 'text-gray-500 font-semibold'"
                            class="px-4 py-2 rounded-lg text-sm transition">Entrada manual</button>
                </div>
            </div>

            {{-- Entrada desde orden de compra --}}
            <form x-show="origen === 'orden'" method="POST" action="{{ route('superadmin.ordenes.recibir-varias') }}" class="flex flex-col min-h-0 flex-1">
                @csrf
                <div class="px-7 py-5 overflow-y-auto space-y-4">
                    {{-- Buscador: proveedor u orden --}}
                    <div @click.outside="sugAbierta = false">
                        <label class="block text-sm font-semibold mb-1.5">Proveedor u orden de compra <span style="color:#ef4444;">*</span></label>
                        <div class="relative">
                            <input type="text" x-model="sugQ" @focus="sugAbierta = true; sugActiva = 0" @input="sugAbierta = true; sugActiva = 0"
                                   @keydown.arrow-down.prevent="sugActiva = Math.min(sugActiva + 1, sugerenciasFiltradas.length - 1)"
                                   @keydown.arrow-up.prevent="sugActiva = Math.max(sugActiva - 1, 0)"
                                   @keydown.enter.prevent="sugerenciasFiltradas[sugActiva] && elegirSugerencia(sugerenciasFiltradas[sugActiva])"
                                   placeholder="Escribe el proveedor o el número de orden..."
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                            <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        </div>
                        {{-- Sugerencias: lista en el flujo de la página (no flotante) para que no se recorte --}}
                        <div x-show="!seleccion || sugAbierta" x-cloak class="mt-2 max-h-64 overflow-y-auto bg-white rounded-xl border divide-y" style="border-color:#e7e0cc;">
                            <template x-for="(s, k) in sugerenciasFiltradas" :key="s.tipo + s.id">
                                <button type="button" @mousedown.prevent="elegirSugerencia(s)" @mouseenter="sugActiva = k"
                                        :class="k === sugActiva ? 'bg-purple-50' : 'hover:bg-gray-50'"
                                        class="w-full flex items-center gap-3 px-4 py-3 text-left transition">
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full shrink-0"
                                          :style="s.tipo === 'proveedor' ? 'background:#dcfce7;color:#166534;' : 'background:#f3e8ff;color:#71277a;'"
                                          x-text="s.tipo === 'proveedor' ? 'Proveedor' : 'Orden'"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-bold truncate" style="color:#1c2b16;" x-text="s.titulo"></span>
                                        <span class="block text-[11px] truncate" style="color:#9a9a8a;" x-text="s.detalle"></span>
                                    </span>
                                    <svg class="w-4 h-4 shrink-0 text-gray-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                                </button>
                            </template>
                            <p x-show="!sugerenciasFiltradas.length" class="px-4 py-4 text-center text-xs" style="color:#9a9a8a;">
                                No hay órdenes pendientes que coincidan.
                            </p>
                        </div>
                        @if($ordenesPendientes->isEmpty())
                            <p class="text-xs mt-1.5" style="color:#d97706;">No hay órdenes de compra pendientes por recibir. Usa la entrada manual.</p>
                        @else
                            <p class="text-[11px] mt-1" style="color:#9a9a8a;">Al elegir un proveedor se traen por defecto todos los productos de sus órdenes pendientes.</p>
                        @endif
                    </div>

                    <p x-show="cargando" class="text-sm" style="color:#9a9a8a;">Cargando productos...</p>

                    <template x-if="seleccion && items.length">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl" style="background:#f0fdf4; border:1px solid #bbf7d0;">
                                <p class="text-sm">
                                    <span class="font-extrabold" x-text="seleccion.titulo"></span>
                                    <span class="text-xs" style="color:#5a5a4f;" x-text="`· ${items.length} ${items.length === 1 ? 'producto' : 'productos'} de ${ordenesEnItems} ${ordenesEnItems === 1 ? 'orden' : 'órdenes'}`"></span>
                                </p>
                                <button type="button" @click="limpiarSeleccion()" class="text-xs font-bold px-3 py-1.5 rounded-lg border hover:bg-white" style="border-color:#bbf7d0; color:#166534;">Cambiar</button>
                            </div>

                            <div class="rounded-2xl border overflow-hidden" style="border-color:#f3f0e8;">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="text-left text-[11px] font-bold uppercase tracking-wider" style="background:#faf8f2; color:#71277a;">
                                            <th class="px-4 py-3">Producto</th>
                                            <th class="px-4 py-3 text-center">Cantidad solicitada</th>
                                            <th class="px-4 py-3 text-center">Cantidad de entrada</th>
                                            <th class="px-4 py-3 text-center">Diferencia</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="(it, i) in items" :key="it.orden_id + '-' + it.producto_id">
                                            <tr class="border-t" style="border-color:#f3f0e8;">
                                                <td class="px-4 py-3">
                                                    <p class="font-bold" :class="!it.producto_existe && 'line-through text-gray-400'" x-text="it.nombre"></p>
                                                    <span x-show="!it.producto_existe" class="inline-block mt-0.5 text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full" style="background:#fee2e2; color:#991b1b;">Producto eliminado</span>
                                                    <p class="text-[11px]" style="color:#9a9a8a;">
                                                        <span x-text="it.unidad || 'uds'"></span> ·
                                                        <span class="font-mono" x-text="it.numero_orden"></span>
                                                    </p>
                                                    <input type="hidden" :name="`items[${i}][orden_id]`" :value="it.orden_id">
                                                    <input type="hidden" :name="`items[${i}][producto_id]`" :value="it.producto_id">
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg font-extrabold" style="background:#f3f0e8; color:#5a5a4f;" title="La cantidad solicitada no se puede editar">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                        <span x-text="it.cantidad_solicitada"></span>
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    <input type="number" :name="`items[${i}][cantidad_comprada]`" x-model.number="it.cantidad_comprada"
                                                           min="0" max="9999999" step="1" required
                                                           onkeydown="if(['e','E','+','-','.'].includes(event.key)) event.preventDefault();"
                                                           :readonly="!it.producto_existe"
                                                           :title="!it.producto_existe ? 'Este producto fue eliminado: no se le puede dar entrada' : ''"
                                                           :class="!it.producto_existe ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white'"
                                                           class="w-24 px-3 py-2 rounded-lg border text-center font-extrabold outline-none" style="border-color:#bbf7d0;">
                                                </td>
                                                <td class="px-4 py-3 text-center font-extrabold"
                                                    :style="`color:${!it.producto_existe ? '#9a9a8a' : (dif(it) === 0 ? '#16a34a' : (dif(it) < 0 ? '#d97706' : '#2563eb'))}`"
                                                    x-text="!it.producto_existe ? '—' : (dif(it) === 0 ? 'Completo' : (dif(it) > 0 ? '+' + dif(it) : dif(it)))"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold mb-1.5">Fecha de entrada <span style="color:#ef4444;">*</span></label>
                                <input type="date" name="fecha_recepcion" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required
                                       class="w-full sm:w-1/2 px-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                                <p class="text-[11px] mt-1" style="color:#9a9a8a;">
                                    Las órdenes quedarán <strong>recibidas</strong> y la cantidad de entrada se sumará al inventario.
                                    Si todos los productos de una orden quedan en 0, esa orden sigue pendiente.
                                </p>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="flex justify-end gap-3 px-7 py-4 border-t shrink-0" style="border-color:#f3f0e8;">
                    <button type="button" @click="cerrar()" class="px-5 py-2.5 rounded-xl font-bold text-sm border hover:bg-gray-50" style="border-color:#e7e0cc; color:#5a5a4f;">Cancelar</button>
                    <button type="submit" :disabled="!items.length" :class="!items.length && 'opacity-50 cursor-not-allowed'"
                            class="px-5 py-2.5 rounded-xl font-bold text-sm text-white" style="background:#39a900;">Registrar entrada</button>
                </div>
            </form>

            {{-- Entrada manual (múltiples productos) --}}
            <form x-show="origen === 'manual'" method="POST" action="{{ route('superadmin.movimientos.entrada') }}" class="flex flex-col min-h-0 flex-1">
                @csrf
                <div class="px-7 py-5 overflow-y-auto space-y-5">
                    {{-- Selector múltiple de productos --}}
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <label class="block text-sm font-semibold">Productos <span style="color:#ef4444;">*</span></label>
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full"
                                      :style="itemsEntrada.length ? 'background:#dcfce7; color:#166534;' : 'background:#f3f0e8; color:#5a5a4f;'"
                                      x-text="itemsEntrada.length === 1 ? '1 fila' : `${itemsEntrada.length} filas`"></span>
                                <button type="button" x-show="itemsEntrada.length > 0" @click="itemsEntrada = []"
                                        class="text-[11px] font-bold text-red-600 hover:underline">Limpiar</button>
                            </div>
                        </div>

                        <div class="relative">
                            <input type="text" x-model="busqueda" placeholder="Busca el producto o el proveedor..."
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                            <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        </div>
                        <p class="text-[11px] mt-2 mb-1.5 font-semibold" style="color:#9a9a8a;">Toca un producto para agregar una fila. Puedes agregar el mismo producto varias veces (p. ej. lotes con distinto vencimiento):</p>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 max-h-56 overflow-y-auto p-0.5">
                            <template x-for="p in filtrados" :key="p.id">
                                <button type="button" @click="agregarAEntrada(p)"
                                        :class="estaEnEntrada(p.id) ? 'border-green-500 ring-2 ring-green-200 bg-green-50/40' : 'hover:border-purple-300'"
                                        class="rounded-xl border overflow-hidden text-left transition hover:shadow-md relative"
                                        :style="estaEnEntrada(p.id) ? '' : 'border-color:#f3f0e8;'">
                                    <span x-show="estaEnEntrada(p.id)"
                                          class="absolute top-1.5 right-1.5 z-10 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold text-white shadow-xs"
                                          style="background:#39a900;" x-text="filasDe(itemsEntrada, p.id) > 1 ? `✓ ×${filasDe(itemsEntrada, p.id)}` : '✓ Agregado'"></span>
                                    <div class="h-16 flex items-center justify-center" style="background:#f7f5ee;">
                                        <template x-if="p.imagen"><img :src="p.imagen" :alt="p.nombre" class="h-full w-full object-cover"></template>
                                        <template x-if="!p.imagen"><span class="text-2xl font-extrabold" style="color:#c9c2a8;" x-text="p.nombre.charAt(0).toUpperCase()"></span></template>
                                    </div>
                                    <div class="px-2.5 py-2">
                                        <p class="text-xs font-bold leading-tight" x-text="p.nombre"></p>
                                        <p class="text-[10px] mt-0.5 font-semibold truncate" :style="p.proveedor ? 'color:#71277a;' : 'color:#9a9a8a;'" x-text="p.proveedor || 'Sin proveedor'"></p>
                                        <span class="inline-block mt-1 text-[10px] font-bold px-1.5 py-0.5 rounded-full" :style="estiloStock(p)"
                                              x-text="`${p.stock} ${p.unidad || ''}`"></span>
                                    </div>
                                </button>
                            </template>
                        </div>
                        <p x-show="!filtrados.length" class="px-4 py-4 text-center text-xs" style="color:#9a9a8a;">No se encontraron productos.</p>
                    </div>

                    {{-- Lista de productos agregados a esta entrada --}}
                    <div x-show="itemsEntrada.length > 0" class="space-y-3">
                        <p class="text-xs font-extrabold uppercase tracking-wider" style="color:#166534;">
                            Detalle de productos a ingresar
                        </p>

                        <div class="space-y-2.5">
                            <template x-for="(it, idx) in itemsEntrada" :key="it.uid">
                                <div class="p-3.5 rounded-2xl border flex flex-col sm:flex-row sm:items-center gap-3" style="border-color:#bbf7d0; background:#f9fdf7;">
                                    <input type="hidden" :name="`items[${idx}][producto_id]`" :value="it.id">

                                    <div class="flex-1 min-w-0">
                                        <p class="font-extrabold text-sm truncate" x-text="it.nombre"></p>
                                        <p class="text-[11px] font-semibold truncate" style="color:#71277a;" x-text="it.proveedor || 'Sin proveedor'"></p>
                                        <p class="text-[11px] mt-0.5" style="color:#5a5a4f;">
                                            Actual: <strong x-text="`${it.stock} ${it.unidad}`"></strong>
                                            <template x-if="totalDe(itemsEntrada, it.id) > 0">
                                                <span class="font-bold" style="color:#166534;" x-text="` → ${it.stock + totalDe(itemsEntrada, it.id)} ${it.unidad}`"></span>
                                            </template>
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap sm:flex-nowrap items-end gap-2.5">
                                        <div class="w-32">
                                            <label class="block text-[11px] font-bold mb-1" style="color:#5a5a4f;">Cantidad <span style="color:#ef4444;">*</span></label>
                                            <div class="relative">
                                                <input type="number" :id="`entrada-cant-${it.uid}`"
                                                       :name="`items[${idx}][cantidad]`"
                                                       x-model.number="it.cantidad"
                                                       min="1" max="9999999" step="1" required
                                                       onkeydown="if(['e','E','+','-','.'].includes(event.key)) event.preventDefault();"
                                                       class="w-full px-3 py-2 pr-12 rounded-xl border text-sm font-extrabold outline-none bg-white" style="border-color:#bbf7d0;">
                                                <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400" x-text="it.unidad"></span>
                                            </div>
                                        </div>

                                        <div class="w-40">
                                            <label class="block text-[11px] font-bold mb-1" style="color:#5a5a4f;">Vencimiento <span class="font-normal text-gray-400">(opc.)</span></label>
                                            <input type="date" :name="`items[${idx}][fecha_vencimiento]`"
                                                   x-model="it.fecha_vencimiento"
                                                   min="{{ now()->addDay()->toDateString() }}"
                                                   class="w-full px-2.5 py-2 rounded-xl border text-xs outline-none bg-white" style="border-color:#e7e0cc;">
                                        </div>

                                        <button type="button" @click="duplicarFila('entrada', it)" title="Agregar otra fila de este producto"
                                                class="h-9 px-2.5 rounded-xl flex items-center gap-1 shrink-0 text-[11px] font-bold hover:bg-green-100 transition"
                                                style="background:#dcfce7; color:#166534;">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                                            Fila
                                        </button>
                                        <button type="button" @click="quitarFila('entrada', it.uid)" title="Quitar fila"
                                                class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 hover:bg-red-100 transition"
                                                style="background:#fee2e2; color:#dc2626;">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t" style="border-color:#f3f0e8;">
                            <div>
                                <label class="block text-sm font-semibold mb-1.5">Fecha de entrada <span style="color:#ef4444;">*</span></label>
                                <input type="date" name="fecha_entrada" value="{{ old('fecha_entrada', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required
                                       class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold mb-1.5">Notas <span class="text-xs font-normal text-gray-400">(opcional)</span></label>
                                <input type="text" name="notas" value="{{ old('notas') }}" maxlength="500" placeholder="Ej. Compra directa en plaza"
                                       class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-3 px-7 py-4 border-t shrink-0" style="border-color:#f3f0e8;">
                    <button type="button" @click="cerrar()" class="px-5 py-2.5 rounded-xl font-bold text-sm border hover:bg-gray-50" style="border-color:#e7e0cc; color:#5a5a4f;">Cancelar</button>
                    <button type="submit" :disabled="!itemsEntrada.length" :class="!itemsEntrada.length && 'opacity-50 cursor-not-allowed'"
                            class="px-5 py-2.5 rounded-xl font-bold text-sm text-white" style="background:#39a900;"
                            x-text="itemsEntrada.length > 1 ? `Registrar entrada (${itemsEntrada.length} filas)` : 'Registrar entrada'"></button>
                </div>
            </form>
        </div>
    </div>

    {{-- ══ MODAL SALIDA ═══════════════════════════════════════════ --}}
    <div x-show="modal === 'salida'" x-cloak x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4 backdrop-blur-sm" style="background:rgba(28,43,22,.55);"
         @click.self="cerrar()">
        <form method="POST" action="{{ route('superadmin.movimientos.salida') }}" class="bg-white rounded-3xl shadow-2xl w-full max-w-3xl max-h-[92vh] flex flex-col overflow-hidden">
            @csrf
            <div class="flex items-center justify-between px-7 py-5 border-b shrink-0" style="border-color:#f3f0e8; background:#fef2f2;">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center" style="background:#fee2e2; color:#991b1b;">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-extrabold">Registrar salida</h3>
                        <p class="text-xs" style="color:#5a5a4f;">Se descuenta primero de los lotes que vencen antes.</p>
                    </div>
                </div>
                <button type="button" @click="cerrar()" class="w-9 h-9 rounded-xl flex items-center justify-center hover:bg-white text-gray-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="px-7 py-5 overflow-y-auto space-y-4">
                @if($errors->any() && (session('modal') === 'salida' || collect(old('items', []))->contains(fn ($i) => is_array($i) && array_key_exists('motivo', $i))))
                    <div class="px-4 py-3 rounded-xl text-sm" style="background:#fef2f2; border:1px solid #fca5a5; color:#991b1b;">
                        @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                    </div>
                @endif

                {{-- Catálogo: cada toque agrega una fila --}}
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label class="block text-sm font-semibold">Productos <span style="color:#ef4444;">*</span></label>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full"
                                  :style="itemsSalida.length ? 'background:#fee2e2; color:#991b1b;' : 'background:#f3f0e8; color:#5a5a4f;'"
                                  x-text="itemsSalida.length === 1 ? '1 fila' : `${itemsSalida.length} filas`"></span>
                            <button type="button" x-show="itemsSalida.length > 0" @click="itemsSalida = []"
                                    class="text-[11px] font-bold text-red-600 hover:underline">Limpiar</button>
                        </div>
                    </div>
                    <div class="relative">
                        <input type="text" x-model="busqueda" placeholder="Busca el producto o el proveedor..."
                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                        <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    </div>
                    <p class="text-[11px] mt-2 mb-1.5 font-semibold" style="color:#9a9a8a;">Toca un producto para agregar una fila de salida (puedes agregar varios productos o el mismo con otro motivo):</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 max-h-56 overflow-y-auto p-0.5">
                        <template x-for="p in filtrados" :key="p.id">
                            <button type="button" @click="agregarASalida(p)"
                                    :class="filasDe(itemsSalida, p.id) ? 'border-red-400 ring-2 ring-red-100 bg-red-50/40' : 'hover:border-purple-300'"
                                    class="rounded-xl border overflow-hidden text-left transition hover:shadow-md relative"
                                    :style="filasDe(itemsSalida, p.id) ? '' : 'border-color:#f3f0e8;'">
                                <span x-show="filasDe(itemsSalida, p.id)"
                                      class="absolute top-1.5 right-1.5 z-10 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold text-white shadow-xs"
                                      style="background:#dc2626;" x-text="filasDe(itemsSalida, p.id) > 1 ? `✓ ×${filasDe(itemsSalida, p.id)}` : '✓ Agregado'"></span>
                                <div class="h-16 flex items-center justify-center" style="background:#f7f5ee;">
                                    <template x-if="p.imagen"><img :src="p.imagen" :alt="p.nombre" class="h-full w-full object-cover"></template>
                                    <template x-if="!p.imagen"><span class="text-2xl font-extrabold" style="color:#c9c2a8;" x-text="p.nombre.charAt(0).toUpperCase()"></span></template>
                                </div>
                                <div class="px-2.5 py-2">
                                    <p class="text-xs font-bold leading-tight" x-text="p.nombre"></p>
                                    <p class="text-[10px] mt-0.5 font-semibold truncate" :style="p.proveedor ? 'color:#71277a;' : 'color:#9a9a8a;'" x-text="p.proveedor || 'Sin proveedor'"></p>
                                    <span class="inline-block mt-1 text-[10px] font-bold px-1.5 py-0.5 rounded-full" :style="estiloStock(p)"
                                          x-text="`${p.stock} ${p.unidad || ''}`"></span>
                                </div>
                            </button>
                        </template>
                    </div>
                    <p x-show="!filtrados.length" class="px-4 py-4 text-center text-xs" style="color:#9a9a8a;">No hay productos con stock que coincidan.</p>
                </div>

                {{-- Filas de salida --}}
                <div x-show="itemsSalida.length > 0" class="space-y-2.5">
                    <p class="text-xs font-extrabold uppercase tracking-wider" style="color:#991b1b;">Detalle de la salida</p>
                    <template x-for="(it, idx) in itemsSalida" :key="it.uid">
                        <div class="p-3.5 rounded-2xl border space-y-2.5" style="border-color:#fecaca; background:#fffafa;">
                            <input type="hidden" :name="`items[${idx}][producto_id]`" :value="it.id">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-extrabold text-sm truncate" x-text="it.nombre"></p>
                                    <p class="text-[11px] font-semibold" :style="`color:${excedeStock(it.id) ? '#dc2626' : '#5a5a4f'}`"
                                       x-text="excedeStock(it.id) ? `Solo hay ${it.stock} ${it.unidad} disponibles (en total en las filas: ${totalDe(itemsSalida, it.id)})` : `Stock: ${it.stock} ${it.unidad} → quedará en ${it.stock - totalDe(itemsSalida, it.id)} ${it.unidad}`"></p>
                                </div>
                                <div class="flex gap-2 shrink-0">
                                    <button type="button" @click="duplicarFila('salida', it)" title="Agregar otra fila de este producto"
                                            class="h-9 px-2.5 rounded-xl flex items-center gap-1 text-[11px] font-bold hover:bg-red-100 transition"
                                            style="background:#fee2e2; color:#991b1b;">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                                        Fila
                                    </button>
                                    <button type="button" @click="quitarFila('salida', it.uid)" title="Quitar fila"
                                            class="w-9 h-9 rounded-xl flex items-center justify-center hover:bg-red-100 transition"
                                            style="background:#fee2e2; color:#dc2626;">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block text-[11px] font-bold mb-1" style="color:#5a5a4f;">Cantidad <span style="color:#ef4444;">*</span></label>
                                    <div class="relative">
                                        <input type="number" :id="`salida-cant-${it.uid}`" :name="`items[${idx}][cantidad]`" x-model.number="it.cantidad"
                                               min="1" :max="it.stock" step="1" required
                                               onkeydown="if(['e','E','+','-','.'].includes(event.key)) event.preventDefault();"
                                               class="w-full px-3 py-2 pr-12 rounded-xl border text-sm font-extrabold outline-none bg-white" style="border-color:#fecaca;">
                                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400" x-text="it.unidad"></span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold mb-1" style="color:#5a5a4f;">Motivo <span style="color:#ef4444;">*</span></label>
                                    <select :name="`items[${idx}][motivo]`" x-model="it.motivo" required
                                            class="w-full px-3 py-2 rounded-xl border text-sm outline-none bg-white" style="border-color:#e7e0cc;">
                                        <option value="merma">Merma / Avería</option>
                                        <option value="vencido">Producto Vencido / Caducado</option>
                                        <option value="consumo_interno">Consumo interno</option>
                                        <option value="ajuste">Ajuste de inventario</option>
                                        <option value="venta">Venta</option>
                                        <option value="otro">Otro</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold mb-1" style="color:#5a5a4f;">Detalle <span class="font-normal text-gray-400">(opc.)</span></label>
                                    <input type="text" :name="`items[${idx}][motivo_detalle]`" x-model="it.motivo_detalle" maxlength="200" placeholder="Ej. Llegó golpeado"
                                           class="w-full px-3 py-2 rounded-xl border text-sm outline-none bg-white" style="border-color:#e7e0cc;">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
            <div class="flex justify-end gap-3 px-7 py-4 border-t shrink-0" style="border-color:#f3f0e8;">
                <button type="button" @click="cerrar()" class="px-5 py-2.5 rounded-xl font-bold text-sm border hover:bg-gray-50" style="border-color:#e7e0cc; color:#5a5a4f;">Cancelar</button>
                <button type="submit" :disabled="!salidaValida" :class="!salidaValida && 'opacity-50 cursor-not-allowed'"
                        class="px-5 py-2.5 rounded-xl font-bold text-sm text-white" style="background:#dc2626;"
                        x-text="itemsSalida.length > 1 ? `Registrar salida (${itemsSalida.length} filas)` : 'Registrar salida'"></button>
            </div>
        </form>
    </div>
</div>

@php
    // Ventana a reabrir si volvió un error de validación
    $modalConError = session('modal') ?: (old('fecha_entrada') ? 'entrada'
        : (collect(old('items', []))->contains(fn ($i) => is_array($i) && array_key_exists('motivo', $i)) ? 'salida' : null));
    $hayOrdenesPendientes = $ordenesPendientes->isNotEmpty();
@endphp
<script>
function movimientos() {
    return {
        productos: @json($productos),
        urlConsultar: @json(route('superadmin.ordenes.consultar')),
        modal: null,
        pestana: @json($pestanaInicial),
        origen: 'orden',
        busqueda: '',
        busquedaCatalogo: '',
        producto: null,
        cantidad: '',
        sugerencias: @json($sugerenciasOrden),
        urlPendientesProveedor: @json(route('superadmin.ordenes.pendientes-proveedor')),
        sugQ: '',
        sugAbierta: false,
        sugActiva: 0,
        seleccion: null,
        items: [],
        itemsEntrada: [],
        itemsSalida: [],
        uidSeq: 0,
        cargando: false,

        init() {
            // Si hubo error de validación, reabrir el modal correspondiente
            const tipoError = @json($modalConError);
            const oldItems = @json(old('items', []));
            const restaurar = (destino, extra) => {
                (Array.isArray(oldItems) ? oldItems : Object.values(oldItems || {})).forEach(oldIt => {
                    const prev = this.productos.find(p => p.id == oldIt.producto_id);
                    if (prev) this[destino].push({ ...this.filaBase(prev), ...extra(oldIt) });
                });
            };
            if (tipoError === 'entrada') {
                this.abrir('entrada', 'manual');
                restaurar('itemsEntrada', o => ({ cantidad: o.cantidad || 1, fecha_vencimiento: o.fecha_vencimiento || '' }));
            } else if (tipoError === 'salida') {
                this.abrir('salida');
                restaurar('itemsSalida', o => ({ cantidad: o.cantidad || 1, motivo: o.motivo || 'merma', motivo_detalle: o.motivo_detalle || '' }));
            }
        },
        /** Cambia de pestaña y la deja en la URL (al recargar se queda en la misma). */
        cambiarPestana(p) {
            this.pestana = p;
            const url = new URL(window.location.href);
            url.searchParams.set('pestana', p);
            history.replaceState(null, '', url);
        },
        /** Desde la pestaña de órdenes: abre la entrada con esa orden ya cargada. */
        recibirOrden(id) {
            this.abrir('entrada', 'orden');
            const s = this.sugerencias.find(x => x.tipo === 'orden' && x.id === id);
            if (s) this.elegirSugerencia(s);
        },
        abrir(tipo, origen = null) {
            this.modal = tipo;
            this.producto = null;
            this.busqueda = '';
            this.cantidad = '';
            this.itemsEntrada = [];
            this.itemsSalida = [];
            if (tipo === 'entrada') {
                this.origen = origen || (@json($hayOrdenesPendientes) ? 'orden' : 'manual');
                this.limpiarSeleccion();
            }
            document.body.style.overflow = 'hidden';
        },
        cerrar() {
            this.modal = null;
            document.body.style.overflow = '';
        },
        /** Texto sin tildes y en minúsculas, para buscar sin importar acentos. */
        norm(t) {
            return String(t || '').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
        },
        get filtrados() {
            const q = this.norm(this.busqueda.trim());
            const base = this.modal === 'salida' ? this.productos.filter(p => p.stock > 0) : this.productos;
            return q ? base.filter(p => this.norm(p.nombre + ' ' + (p.proveedor || '')).includes(q)) : base;
        },
        get catalogo() {
            const q = this.norm(this.busquedaCatalogo.trim());
            return q ? this.productos.filter(p => this.norm(p.nombre + ' ' + (p.categoria || '') + ' ' + (p.proveedor || '')).includes(q)) : this.productos;
        },
        estiloStock(p) {
            return p.stock <= 0 ? 'background:#fee2e2;color:#991b1b;'
                : (p.minimo && p.stock <= p.minimo ? 'background:#fef3c7;color:#92400e;' : 'background:#dcfce7;color:#166534;');
        },
        /** Abre la entrada (manual) o la salida con el producto ya elegido desde el catálogo. */
        abrirConProducto(tipo, p) {
            if (tipo === 'salida' && p.stock <= 0) return;
            this.abrir(tipo, 'manual');
            if (tipo === 'entrada') {
                this.agregarAEntrada(p);
                return;
            }
            this.agregarASalida(p);
        },
        /** Datos comunes de una fila (entrada o salida) a partir de un producto del catálogo. */
        filaBase(p) {
            return {
                uid: ++this.uidSeq,
                id: p.id,
                nombre: p.nombre,
                unidad: p.unidad || '',
                stock: parseInt(p.stock) || 0,
                minimo: p.minimo,
                proveedor: p.proveedor || '',
                imagen: p.imagen || null,
            };
        },
        filasDe(lista, id) {
            return lista.filter(it => it.id === id).length;
        },
        totalDe(lista, id) {
            return lista.filter(it => it.id === id).reduce((t, it) => t + (parseInt(it.cantidad) || 0), 0);
        },
        enfocar(prefijo, uid) {
            this.$nextTick(() => {
                const el = document.getElementById(`${prefijo}-cant-${uid}`);
                if (el) { el.focus(); el.select(); }
            });
        },
        estaEnEntrada(id) {
            return this.filasDe(this.itemsEntrada, id) > 0;
        },
        /** Cada toque en el catálogo agrega una fila nueva (el mismo producto puede ir en varias filas). */
        agregarAEntrada(p) {
            const fila = { ...this.filaBase(p), cantidad: 1, fecha_vencimiento: '' };
            this.itemsEntrada.push(fila);
            this.enfocar('entrada', fila.uid);
        },
        agregarASalida(p) {
            if ((parseInt(p.stock) || 0) <= 0) return;
            const fila = { ...this.filaBase(p), cantidad: 1, motivo: 'merma', motivo_detalle: '' };
            this.itemsSalida.push(fila);
            this.enfocar('salida', fila.uid);
        },
        /** "+ Fila": agrega otra fila del mismo producto justo debajo. */
        duplicarFila(tipo, it) {
            const lista = tipo === 'entrada' ? this.itemsEntrada : this.itemsSalida;
            const fila = tipo === 'entrada'
                ? { ...it, uid: ++this.uidSeq, cantidad: 1, fecha_vencimiento: '' }
                : { ...it, uid: ++this.uidSeq, cantidad: 1, motivo_detalle: '' };
            lista.splice(lista.indexOf(it) + 1, 0, fila);
            this.enfocar(tipo, fila.uid);
        },
        quitarFila(tipo, uid) {
            if (tipo === 'entrada') this.itemsEntrada = this.itemsEntrada.filter(it => it.uid !== uid);
            else this.itemsSalida = this.itemsSalida.filter(it => it.uid !== uid);
        },
        excedeStock(id) {
            const fila = this.itemsSalida.find(it => it.id === id);
            return fila ? this.totalDe(this.itemsSalida, id) > fila.stock : false;
        },
        get salidaValida() {
            return this.itemsSalida.length > 0
                && this.itemsSalida.every(it => (parseInt(it.cantidad) || 0) > 0 && it.motivo && !this.excedeStock(it.id));
        },
        get sugerenciasFiltradas() {
            const q = this.norm(this.sugQ.trim());
            const norm = t => this.norm(t);
            const lista = q ? this.sugerencias.filter(s => norm(s.titulo + ' ' + s.detalle).includes(q)) : this.sugerencias;
            return lista.slice(0, 50);
        },
        get ordenesEnItems() {
            return new Set(this.items.map(it => it.orden_id)).size;
        },
        limpiarSeleccion() {
            this.seleccion = null;
            this.items = [];
            this.sugQ = '';
        },
        async elegirSugerencia(s) {
            this.seleccion = s;
            this.sugQ = s.titulo;
            this.sugAbierta = false;
            this.items = [];
            this.cargando = true;
            try {
                const url = new URL(s.tipo === 'proveedor' ? this.urlPendientesProveedor : this.urlConsultar, window.location.origin);
                url.searchParams.set(s.tipo === 'proveedor' ? 'proveedor_id' : 'id', s.id);
                const resp = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await resp.json();
                if (!data.ok) return;
                const items = s.tipo === 'proveedor'
                    ? data.items
                    : data.items.map(it => ({ ...it, orden_id: data.orden.id, numero_orden: data.orden.numero_orden }));
                // Por defecto la cantidad de entrada es la solicitada; se ajusta si llegó distinto
                // Productos eliminados del sistema quedan en 0 (no se les puede dar entrada)
                this.items = items.map(it => ({ ...it, cantidad_comprada: it.producto_existe ? (it.cantidad_comprada ?? it.cantidad_solicitada) : 0 }));
            } finally {
                this.cargando = false;
            }
        },
        dif(it) {
            return (parseInt(it.cantidad_comprada) || 0) - it.cantidad_solicitada;
        },
    };
}
</script>
</x-superadmin-layout>
