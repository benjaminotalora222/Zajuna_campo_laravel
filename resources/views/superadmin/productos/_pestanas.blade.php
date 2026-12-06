{{-- Pestañas del módulo Productos: catálogo y su submódulo de Tarifas de IVA --}}
@php
    $pestanas = [
        ['ruta' => 'superadmin.productos.index',              'activa' => request()->routeIs('superadmin.productos.index'),         'texto' => 'Catálogo de productos'],
        ['ruta' => 'superadmin.productos.tarifas-iva.index',  'activa' => request()->routeIs('superadmin.productos.tarifas-iva.*'),  'texto' => 'Tarifas de IVA'],
    ];
@endphp
<div class="flex items-center gap-1 p-1 mb-6 bg-white rounded-xl border border-gray-100 shadow-sm w-fit">
    @foreach($pestanas as $p)
        <a href="{{ route($p['ruta']) }}"
           class="px-4 py-2 rounded-lg text-sm transition {{ $p['activa'] ? 'font-bold shadow-xs' : 'font-semibold text-gray-500 hover:text-gray-800 hover:bg-gray-50' }}"
           style="{{ $p['activa'] ? 'background:#fdc300; color:#71277a;' : '' }}">
            {{ $p['texto'] }}
        </a>
    @endforeach
</div>
