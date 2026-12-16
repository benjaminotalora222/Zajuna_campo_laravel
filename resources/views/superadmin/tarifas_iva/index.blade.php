@php $title = 'Tarifas de IVA'; @endphp

<x-superadmin-layout :title="$title">
<div class="px-8 py-8 max-w-screen-xl mx-auto" style="color:#1c2b16;"
     x-data="tarifasIva()">

    @include('superadmin.productos._pestanas')

    {{-- ENCABEZADO --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl font-extrabold leading-tight">Tarifas de IVA</h1>
            <p class="text-sm mt-1" style="color:#5a5a4f;">Crea, activa o desactiva las tarifas de IVA que se usan en productos y ventas.</p>
        </div>
        <button type="button" @click="abrirCrear()"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm transition hover:opacity-90 shrink-0 shadow-sm"
                style="background:#fdc300; color:#71277a;">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/>
            </svg>
            Nueva tarifa de IVA
        </button>
    </div>

    {{-- ALERTAS --}}
    @if(session('success'))
    <div class="flex items-center gap-3 px-4 py-3 rounded-xl mb-6 text-sm font-semibold"
         style="background:#f0fdf4; border:1px solid #86efac; color:#166534;">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="10"/>
        </svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div class="flex items-center gap-3 px-4 py-3 rounded-xl mb-6 text-sm font-semibold"
         style="background:#fef2f2; border:1px solid #fca5a5; color:#991b1b;">
        {{ session('error') }}
    </div>
    @endif

    {{-- REGLA --}}
    <div class="flex items-start gap-3 px-4 py-3 rounded-xl mb-6 text-sm"
         style="background:#faf5ff; border:1px solid #e9d5ff; color:#5b2163;">
        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
        </svg>
        <div>
            <p class="font-bold">El IVA no se puede cambiar hacia atrás.</p>
            <p class="text-xs mt-0.5">
                El IVA de cada producto se asigna aquí: elige los productos de una tarifa y la fecha desde la que aplica.
                Las ventas registradas antes de esa fecha conservan el IVA con que se hicieron; las ventas desde esa fecha usan la tarifa nueva.
                Una tarifa nueva aplica desde su fecha de inicio (hoy o una fecha futura). Al desactivar o activar una tarifa,
                el cambio aplica desde hoy y las ventas de días anteriores conservan el IVA con que se registraron.
                El porcentaje de una tarifa no se edita: para otro valor, crea una tarifa nueva y desactiva la anterior.
            </p>
        </div>
    </div>

    {{-- STATS --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        @php
            $tarjetas = [
                ['Tarifas registradas', $stats['total'], '#1c2b16'],
                ['Vigentes hoy', $stats['vigentes'], '#39a900'],
                ['Activas', $stats['activas'], '#71277a'],
                ['Inactivas', $stats['inactivas'], '#d97706'],
            ];
        @endphp
        @foreach($tarjetas as [$label, $valor, $color])
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
            <p class="text-2xl font-extrabold" style="color:{{ $color }};">{{ $valor }}</p>
            <p class="text-xs" style="color:#9a9a8a;">{{ $label }}</p>
        </div>
        @endforeach
    </div>

    {{-- FILTRO --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-6">
        <form method="GET" action="{{ route('superadmin.productos.tarifas-iva.index') }}" class="flex flex-wrap gap-3 items-center">
            <select name="estado" class="px-3 py-2 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                <option value="">Todos los estados</option>
                <option value="1" {{ request('estado') === '1' ? 'selected' : '' }}>Activas</option>
                <option value="0" {{ request('estado') === '0' ? 'selected' : '' }}>Inactivas</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl font-bold text-sm border hover:bg-gray-50 transition" style="border-color:#e7e0cc; color:#5a5a4f;">Filtrar</button>
            @if(request()->filled('estado'))
                <a href="{{ route('superadmin.productos.tarifas-iva.index') }}" class="px-4 py-2 rounded-xl font-bold text-sm border hover:bg-gray-50 transition" style="border-color:#e7e0cc; color:#5a5a4f;">Limpiar</a>
            @endif
        </form>
    </div>

    {{-- TABLA --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide" style="color:#9a9a8a; background:#fafafa;">
                    <th class="px-5 py-3">Porcentaje</th>
                    <th class="px-5 py-3">Nombre</th>
                    <th class="px-5 py-3">Historial de vigencia</th>
                    <th class="px-5 py-3">Productos hoy</th>
                    <th class="px-5 py-3">Estado</th>
                    <th class="px-5 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @forelse($tarifas as $t)
                @php
                    $vigenteHoy = $t->vigencias->contains(fn($v) => $v->fecha_inicio->lte(today()) && (!$v->fecha_fin || $v->fecha_fin->gte(today())));
                    $programada = $t->vigencias->contains(fn($v) => $v->fecha_inicio->gt(today()));
                    $tarifaJson = json_encode($t->only(['id', 'nombre', 'descripcion', 'porcentaje']), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP);
                @endphp
                <tr class="border-t border-gray-100 align-top">
                    <td class="px-5 py-4">
                        <span class="text-lg font-extrabold" style="color:#71277a;">{{ rtrim(rtrim(number_format($t->porcentaje, 2, ',', ''), '0'), ',') }}%</span>
                    </td>
                    <td class="px-5 py-4">
                        <p class="font-bold">{{ $t->nombre }}</p>
                        @if($t->descripcion)
                            <p class="text-xs mt-0.5" style="color:#9a9a8a;">{{ $t->descripcion }}</p>
                        @endif
                        @if($t->creador)
                            <p class="text-[11px] mt-1" style="color:#b0b0a0;">Creada por {{ $t->creador->name }}</p>
                        @endif
                    </td>
                    <td class="px-5 py-4">
                        <ul class="space-y-1 text-xs" style="color:#5a5a4f;">
                            @forelse($t->vigencias as $v)
                                <li>
                                    Desde <strong>{{ $v->fecha_inicio->format('d/m/Y') }}</strong>
                                    @if($v->fecha_fin)
                                        hasta <strong>{{ $v->fecha_fin->format('d/m/Y') }}</strong>
                                    @else
                                        <span class="text-green-700 font-semibold">— sin fecha fin</span>
                                    @endif
                                </li>
                            @empty
                                <li class="italic" style="color:#9a9a8a;">Sin periodos de vigencia</li>
                            @endforelse
                        </ul>
                    </td>
                    <td class="px-5 py-4">
                        @php $nProd = $productosPorTarifa[$t->id] ?? 0; @endphp
                        <span class="text-sm font-extrabold" style="color:{{ $nProd ? '#1c2b16' : '#b0b0a0' }};">{{ $nProd }}</span>
                        <span class="text-xs" style="color:#9a9a8a;">{{ $nProd === 1 ? 'producto' : 'productos' }}</span>
                    </td>
                    <td class="px-5 py-4">
                        @if($t->activo && $vigenteHoy)
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-green-100 text-green-700">Vigente</span>
                        @elseif($t->activo && $programada)
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">Programada</span>
                        @elseif($t->activo)
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-green-100 text-green-700">Activa</span>
                        @else
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">Inactiva</span>
                        @endif
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex justify-end gap-2">
                            @if($t->activo)
                            <button type="button" @click='abrirAsignar({!! $tarifaJson !!})'
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition hover:opacity-90"
                                    style="background:#faf5ff; color:#71277a; border:1px solid #e9d5ff;">
                                Asignar productos
                            </button>
                            @endif
                            <button type="button" @click='abrirEditar({!! $tarifaJson !!})'
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold border hover:bg-gray-50 transition"
                                    style="border-color:#e7e0cc; color:#5a5a4f;">
                                Editar
                            </button>
                            <button type="button"
                                    @click="confirmar = { abierto: true, activo: {{ $t->activo ? 'true' : 'false' }}, url: '{{ route('superadmin.productos.tarifas-iva.toggle', $t) }}', nombre: {{ json_encode($t->nombre) }}, porcentaje: '{{ (float) $t->porcentaje }}' }"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition hover:opacity-90"
                                    style="{{ $t->activo ? 'background:#fef3c7; color:#92400e;' : 'background:#dcfce7; color:#166534;' }}">
                                {{ $t->activo ? 'Desactivar' : 'Activar' }}
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-5 py-10 text-center text-sm" style="color:#9a9a8a;">No hay tarifas de IVA registradas.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{-- MODAL CREAR --}}
    <div x-show="modalCrear" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(0,0,0,.45);"
         @click.self="modalCrear = false">
        <form method="POST" action="{{ route('superadmin.productos.tarifas-iva.store') }}"
              class="bg-white rounded-2xl shadow-xl w-full max-w-3xl p-6 space-y-4 max-h-[92vh] overflow-y-auto">
            @csrf
            <h2 class="text-lg font-extrabold">Nueva tarifa de IVA</h2>

            @if($errors->any() && !old('_editing_id'))
                <div class="px-3 py-2 rounded-xl text-xs" style="background:#fef2f2; color:#991b1b;">
                    @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif

            <div>
                <label class="block text-sm font-semibold mb-1.5">Nombre <span class="text-red-500">*</span></label>
                <input type="text" name="nombre" value="{{ old('_editing_id') ? '' : old('nombre') }}" required maxlength="100" placeholder="Ej: Tarifa general"
                       class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1.5">Porcentaje (%) <span class="text-red-500">*</span></label>
                <input type="number" name="porcentaje" value="{{ old('porcentaje') }}" required min="0" max="100" step="0.01" placeholder="Ej: 19"
                       onkeydown="if(['e','E','+','-'].includes(event.key)) event.preventDefault();"
                       class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                <p class="text-[11px] mt-1" style="color:#9a9a8a;">No se podrá modificar después de creada.</p>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1.5">Vigente desde <span class="text-red-500">*</span></label>
                <input type="date" name="fecha_inicio" value="{{ old('fecha_inicio', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required
                       class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                <p class="text-[11px] mt-1" style="color:#9a9a8a;">Hoy o una fecha futura. No se permiten fechas anteriores.</p>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1.5">Descripción</label>
                <input type="text" name="descripcion" value="{{ old('_editing_id') ? '' : old('descripcion') }}" maxlength="255"
                       class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
            </div>

            {{-- Lista de productos con casillas (lo marcado se envía aunque el buscador lo oculte) --}}
            <div>
                <template x-for="id in seleccion" :key="id"><input type="hidden" name="productos[]" :value="id"></template>
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label class="block text-sm font-semibold">Productos a los que aplica <span class="text-xs font-normal text-gray-400">(opcional)</span></label>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full" style="background:#faf5ff; color:#71277a;"
                          x-text="seleccion.length === 1 ? '1 seleccionado' : `${seleccion.length} seleccionados`"></span>
                </div>
                <div class="relative mb-2">
                    <input type="text" x-model="busquedaProd" placeholder="Busca el producto o el proveedor..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                    <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                </div>
                <div class="flex gap-3 mb-1.5 text-[11px] font-bold">
                    <button type="button" @click="marcarVisibles(true)" class="hover:underline" style="color:#71277a;">Marcar todos</button>
                    <button type="button" @click="marcarVisibles(false)" class="hover:underline" style="color:#9a9a8a;">Desmarcar</button>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 max-h-72 overflow-y-auto p-0.5">
                    <template x-for="p in productosFiltrados" :key="p.id">
                        <button type="button" @click="alternar(p.id)"
                                :class="marcado(p.id) ? 'ring-2 ring-yellow-200' : 'hover:border-purple-300'"
                                class="rounded-xl border overflow-hidden text-left transition hover:shadow-md relative"
                                :style="marcado(p.id) ? 'border-color:#fdc300; background:#fffbeb;' : 'border-color:#f3f0e8;'">
                            <span x-show="marcado(p.id)"
                                  class="absolute top-1.5 right-1.5 z-10 w-5 h-5 rounded-full flex items-center justify-center shadow-sm"
                                  style="background:#fdc300; color:#71277a;">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <template x-if="asignar.abierto && p.tarifa_hoy_id === asignar.id">
                                <span class="absolute top-1.5 left-1.5 z-10 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold bg-green-100 text-green-700 shadow-sm">Ya la usa</span>
                            </template>
                            <div class="h-16 flex items-center justify-center" style="background:#f7f5ee;">
                                <template x-if="p.imagen"><img :src="p.imagen" :alt="p.nombre" class="h-full w-full object-cover"></template>
                                <template x-if="!p.imagen"><span class="text-2xl font-extrabold" style="color:#c9c2a8;" x-text="p.nombre.charAt(0).toUpperCase()"></span></template>
                            </div>
                            <div class="px-2.5 py-2">
                                <p class="text-xs font-bold leading-tight" x-text="p.nombre"></p>
                                <p class="text-[10px] mt-0.5 font-semibold truncate" :style="p.proveedor ? 'color:#71277a;' : 'color:#9a9a8a;'" x-text="p.proveedor || 'Sin proveedor'"></p>
                                <span class="inline-block mt-1 text-[10px] font-bold px-1.5 py-0.5 rounded-full" style="background:#faf5ff; color:#71277a;"
                                      x-text="`IVA actual ${fmtPct(p.iva_hoy)}`"></span>
                                <p x-show="p.programada" class="text-[9px] mt-0.5 font-semibold" style="color:#1d4ed8;"
                                   x-text="p.programada ? `Desde ${p.programada.fecha}: ${fmtPct(p.programada.porcentaje)}` : ''"></p>
                                <p x-show="!p.activo" class="text-[9px] mt-0.5 font-semibold" style="color:#9a9a8a;">Inactivo</p>
                            </div>
                        </button>
                    </template>
                </div>
                <p x-show="!productosFiltrados.length" class="px-3 py-4 text-center text-xs" style="color:#9a9a8a;">No se encontraron productos.</p>
                <p class="text-[11px] mt-1" style="color:#9a9a8a;">Toca un producto para marcarlo o desmarcarlo. Los marcados usarán esta tarifa desde la fecha de vigencia.</p>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalCrear = false" class="px-4 py-2 rounded-xl font-bold text-sm border" style="border-color:#e7e0cc; color:#5a5a4f;">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded-xl font-bold text-sm" style="background:#fdc300; color:#71277a;">Crear tarifa</button>
            </div>
        </form>
    </div>

    {{-- MODAL EDITAR (solo nombre y descripción) --}}
    <div x-show="modalEditar" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(0,0,0,.45);"
         @click.self="modalEditar = false">
        <form method="POST" :action="'{{ url('superadmin/productos/tarifas-iva') }}/' + editando.id"
              class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 space-y-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="_editing_id" :value="editando.id">
            <h2 class="text-lg font-extrabold">Editar tarifa de IVA</h2>

            @if($errors->any() && old('_editing_id'))
                <div class="px-3 py-2 rounded-xl text-xs" style="background:#fef2f2; color:#991b1b;">
                    @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif

            <div x-show="editando.porcentaje !== ''">
                <label class="block text-sm font-semibold mb-1.5">Porcentaje</label>
                <p class="px-4 py-2.5 rounded-xl text-sm font-bold" style="background:#f3f0e8; color:#71277a;" x-text="parseFloat(editando.porcentaje) + '% (no editable)'"></p>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1.5">Nombre <span class="text-red-500">*</span></label>
                <input type="text" name="nombre" x-model="editando.nombre" required maxlength="100"
                       class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1.5">Descripción</label>
                <input type="text" name="descripcion" x-model="editando.descripcion" maxlength="255"
                       class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalEditar = false" class="px-4 py-2 rounded-xl font-bold text-sm border" style="border-color:#e7e0cc; color:#5a5a4f;">Cancelar</button>
                <button type="submit" class="px-5 py-2 rounded-xl font-bold text-sm" style="background:#fdc300; color:#71277a;">Guardar</button>
            </div>
        </form>
    </div>


    {{-- MODAL ASIGNAR PRODUCTOS --}}
    <div x-show="asignar.abierto" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(0,0,0,.45);"
         @click.self="asignar.abierto = false">
        <form method="POST" :action="'{{ url('superadmin/productos/tarifas-iva') }}/' + asignar.id + '/productos'"
              class="bg-white rounded-2xl shadow-xl w-full max-w-3xl p-6 space-y-4 max-h-[92vh] overflow-y-auto">
            @csrf
            <input type="hidden" name="_asignando_id" :value="asignar.id">
            <input type="hidden" name="_asignando_nombre" :value="asignar.nombre">
            <input type="hidden" name="_asignando_pct" :value="asignar.porcentaje">
            <div>
                <h2 class="text-lg font-extrabold">Asignar productos a la tarifa</h2>
                <div class="inline-flex items-center gap-2 mt-2 px-3 py-1.5 rounded-xl" style="background:#faf5ff;">
                    <span class="text-base font-extrabold" style="color:#71277a;" x-text="fmtPct(asignar.porcentaje)"></span>
                    <span class="text-sm font-semibold" style="color:#5a5a4f;" x-text="asignar.nombre"></span>
                </div>
            </div>

            @if($errors->any() && old('_asignando_id'))
                <div class="px-3 py-2 rounded-xl text-xs" style="background:#fef2f2; color:#991b1b;">
                    @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif

            <div>
                <label class="block text-sm font-semibold mb-1.5">Vigente desde <span class="text-red-500">*</span></label>
                <input type="date" name="fecha_vigencia" value="{{ old('fecha_vigencia', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required
                       class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                <p class="text-[11px] mt-1" style="color:#9a9a8a;">
                    Desde esta fecha las ventas de estos productos usan este IVA. Las ventas anteriores conservan el IVA con que se registraron.
                </p>
            </div>

            {{-- Lista de productos con casillas (lo marcado se envía aunque el buscador lo oculte) --}}
            <div>
                <template x-for="id in seleccion" :key="id"><input type="hidden" name="productos[]" :value="id"></template>
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label class="block text-sm font-semibold">Productos <span class="text-red-500">*</span></label>
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full" style="background:#faf5ff; color:#71277a;"
                          x-text="seleccion.length === 1 ? '1 seleccionado' : `${seleccion.length} seleccionados`"></span>
                </div>
                <div class="relative mb-2">
                    <input type="text" x-model="busquedaProd" placeholder="Busca el producto o el proveedor..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                    <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                </div>
                <div class="flex gap-3 mb-1.5 text-[11px] font-bold">
                    <button type="button" @click="marcarVisibles(true)" class="hover:underline" style="color:#71277a;">Marcar todos</button>
                    <button type="button" @click="marcarVisibles(false)" class="hover:underline" style="color:#9a9a8a;">Desmarcar</button>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 max-h-72 overflow-y-auto p-0.5">
                    <template x-for="p in productosFiltrados" :key="p.id">
                        <button type="button" @click="alternar(p.id)"
                                :class="marcado(p.id) ? 'ring-2 ring-yellow-200' : 'hover:border-purple-300'"
                                class="rounded-xl border overflow-hidden text-left transition hover:shadow-md relative"
                                :style="marcado(p.id) ? 'border-color:#fdc300; background:#fffbeb;' : 'border-color:#f3f0e8;'">
                            <span x-show="marcado(p.id)"
                                  class="absolute top-1.5 right-1.5 z-10 w-5 h-5 rounded-full flex items-center justify-center shadow-sm"
                                  style="background:#fdc300; color:#71277a;">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <template x-if="asignar.abierto && p.tarifa_hoy_id === asignar.id">
                                <span class="absolute top-1.5 left-1.5 z-10 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold bg-green-100 text-green-700 shadow-sm">Ya la usa</span>
                            </template>
                            <div class="h-16 flex items-center justify-center" style="background:#f7f5ee;">
                                <template x-if="p.imagen"><img :src="p.imagen" :alt="p.nombre" class="h-full w-full object-cover"></template>
                                <template x-if="!p.imagen"><span class="text-2xl font-extrabold" style="color:#c9c2a8;" x-text="p.nombre.charAt(0).toUpperCase()"></span></template>
                            </div>
                            <div class="px-2.5 py-2">
                                <p class="text-xs font-bold leading-tight" x-text="p.nombre"></p>
                                <p class="text-[10px] mt-0.5 font-semibold truncate" :style="p.proveedor ? 'color:#71277a;' : 'color:#9a9a8a;'" x-text="p.proveedor || 'Sin proveedor'"></p>
                                <span class="inline-block mt-1 text-[10px] font-bold px-1.5 py-0.5 rounded-full" style="background:#faf5ff; color:#71277a;"
                                      x-text="`IVA actual ${fmtPct(p.iva_hoy)}`"></span>
                                <p x-show="p.programada" class="text-[9px] mt-0.5 font-semibold" style="color:#1d4ed8;"
                                   x-text="p.programada ? `Desde ${p.programada.fecha}: ${fmtPct(p.programada.porcentaje)}` : ''"></p>
                                <p x-show="!p.activo" class="text-[9px] mt-0.5 font-semibold" style="color:#9a9a8a;">Inactivo</p>
                            </div>
                        </button>
                    </template>
                </div>
                <p x-show="!productosFiltrados.length" class="px-3 py-4 text-center text-xs" style="color:#9a9a8a;">No se encontraron productos.</p>
                
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="asignar.abierto = false" class="px-4 py-2 rounded-xl font-bold text-sm border" style="border-color:#e7e0cc; color:#5a5a4f;">Cancelar</button>
                <button type="submit" :disabled="!seleccion.length" :class="!seleccion.length && 'opacity-50 cursor-not-allowed'"
                        class="px-5 py-2 rounded-xl font-bold text-sm" style="background:#fdc300; color:#71277a;">Asignar</button>
            </div>
        </form>
    </div>

    {{-- MODAL CONFIRMAR ACTIVAR / DESACTIVAR --}}
    <div x-show="confirmar.abierto" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @keydown.escape.window="confirmar.abierto = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(28,43,22,.55); backdrop-filter:blur(2px);"
         @click.self="confirmar.abierto = false">
        <div x-show="confirmar.abierto"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95 translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">

            {{-- Cabecera con icono --}}
            <div class="px-6 pt-7 pb-5 text-center">
                <div class="w-16 h-16 mx-auto rounded-full flex items-center justify-center mb-4"
                     :style="confirmar.activo ? 'background:#fef3c7; color:#d97706;' : 'background:#dcfce7; color:#16a34a;'">
                    {{-- Desactivar --}}
                    <svg x-show="confirmar.activo" class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                    </svg>
                    {{-- Activar --}}
                    <svg x-show="!confirmar.activo" class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10"/><path d="M8 12l3 3 5-6"/>
                    </svg>
                </div>
                <h3 class="text-lg font-extrabold" style="color:#1c2b16;"
                    x-text="confirmar.activo ? '¿Desactivar esta tarifa de IVA?' : '¿Activar esta tarifa de IVA?'"></h3>
                <div class="inline-flex items-center gap-2 mt-3 px-3 py-1.5 rounded-xl" style="background:#faf5ff;">
                    <span class="text-base font-extrabold" style="color:#71277a;" x-text="confirmar.porcentaje + '%'"></span>
                    <span class="text-sm font-semibold" style="color:#5a5a4f;" x-text="confirmar.nombre"></span>
                </div>
            </div>

            {{-- Qué va a pasar --}}
            <div class="mx-6 mb-6 rounded-xl px-4 py-3 text-sm space-y-2" style="background:#fafafa; border:1px solid #f3f0e8; color:#5a5a4f;">
                <template x-if="confirmar.activo">
                    <div class="space-y-2">
                        <p class="flex gap-2"><span style="color:#d97706;">•</span> Dejará de aparecer en ventas y productos <strong>desde hoy</strong>.</p>
                        <p class="flex gap-2"><span style="color:#39a900;">•</span> Las ventas de días anteriores <strong>conservan su IVA</strong>.</p>
                        <p class="flex gap-2"><span style="color:#71277a;">•</span> Podrás activarla de nuevo cuando quieras.</p>
                    </div>
                </template>
                <template x-if="!confirmar.activo">
                    <div class="space-y-2">
                        <p class="flex gap-2"><span style="color:#39a900;">•</span> Volverá a estar disponible <strong>desde hoy</strong>.</p>
                        <p class="flex gap-2"><span style="color:#d97706;">•</span> No aplica a ventas con fechas anteriores.</p>
                    </div>
                </template>
            </div>

            {{-- Botones --}}
            <form method="POST" :action="confirmar.url" class="flex gap-3 px-6 pb-6">
                @csrf
                @method('PATCH')
                <button type="button" @click="confirmar.abierto = false"
                        class="flex-1 py-2.5 rounded-xl font-bold text-sm border hover:bg-gray-50 transition"
                        style="border-color:#e7e0cc; color:#5a5a4f;">
                    Cancelar
                </button>
                <button type="submit"
                        class="flex-1 py-2.5 rounded-xl font-bold text-sm transition hover:opacity-90 shadow-sm"
                        :style="confirmar.activo ? 'background:#f59e0b; color:#fff;' : 'background:#39a900; color:#fff;'"
                        x-text="confirmar.activo ? 'Sí, desactivar' : 'Sí, activar'">
                </button>
            </form>
        </div>
    </div>
</div>
<script>
// Estado de la pantalla (fuera del atributo x-data para que las comillas de los datos no lo corten)
function tarifasIva() {
    return {
        modalCrear: {{ Js::from($errors->any() && !old('_editing_id') && !old('_asignando_id')) }},
        modalEditar: {{ Js::from($errors->any() && (bool) old('_editing_id')) }},
        editando: { id: {{ Js::from(old('_editing_id')) }}, nombre: {{ Js::from(old('nombre', '')) }}, descripcion: {{ Js::from(old('descripcion', '')) }}, porcentaje: '' },
        confirmar: { abierto: false, activo: true, url: '', nombre: '', porcentaje: '' },
        abrirEditar(t) { this.editando = { id: t.id, nombre: t.nombre, descripcion: t.descripcion ?? '', porcentaje: t.porcentaje }; this.modalEditar = true; },

        // ── Asignación de productos ──
        productos: {{ Js::from($productosJs) }},
        busquedaProd: '',
        seleccion: {{ Js::from(array_map('intval', (array) old('productos', []))) }},
        asignar: { abierto: {{ Js::from((bool) old('_asignando_id')) }}, id: {{ Js::from(old('_asignando_id') ? (int) old('_asignando_id') : null) }}, nombre: {{ Js::from(old('_asignando_nombre', '')) }}, porcentaje: {{ Js::from(old('_asignando_pct', '')) }} },
        norm(t) { return String(t || '').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase(); },
        get productosFiltrados() {
            const q = this.norm(this.busquedaProd.trim());
            return q ? this.productos.filter(p => this.norm(p.nombre + ' ' + (p.proveedor || '')).includes(q)) : this.productos;
        },
        marcado(id) { return this.seleccion.includes(id); },
        alternar(id) { this.seleccion = this.marcado(id) ? this.seleccion.filter(x => x !== id) : [...this.seleccion, id]; },
        marcarVisibles(valor) {
            const ids = this.productosFiltrados.map(p => p.id);
            this.seleccion = valor ? [...new Set([...this.seleccion, ...ids])] : this.seleccion.filter(id => !ids.includes(id));
        },
        abrirCrear() { this.seleccion = []; this.busquedaProd = ''; this.modalCrear = true; },
        abrirAsignar(t) {
            this.asignar = { abierto: true, id: t.id, nombre: t.nombre, porcentaje: parseFloat(t.porcentaje) };
            this.seleccion = [];
            this.busquedaProd = '';
        },
        fmtPct(v) { return parseFloat(v) + '%'; },
    };
}
</script>
</x-superadmin-layout>
