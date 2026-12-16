@php
$title = 'Proyectos';

$estadoConfig = [
    'en_progreso' => ['label' => 'En Progreso', 'bg' => '#fdc300', 'color' => '#1c2b16'],
    'planificado' => ['label' => 'Planificado',  'bg' => '#71277a', 'color' => 'white'],
    'completado'  => ['label' => 'Completado',   'bg' => '#39a900', 'color' => 'white'],
    'pausado'     => ['label' => 'Pausado',      'bg' => '#9ca3af', 'color' => 'white'],
];
@endphp

<x-superadmin-layout :title="$title">
<div class="px-8 py-8 max-w-screen-xl mx-auto" style="color:#1c2b16;">

    {{-- ENCABEZADO --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold leading-tight">Gestión de Proyectos</h1>
            <p class="text-sm mt-1" style="color:#5a5a4f;">Administra y da seguimiento a los proyectos agrícolas de tu organización.</p>
        </div>
        {{-- BOTONES DE ACCIÓN PRINCIPAL --}}
        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="{{ route('superadmin.proyectos.aprendices.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold bg-white hover:bg-gray-50 transition shadow-sm"
               style="border-color:#e7e0cc; color:#1c2b16;" title="Ver listado de aprendices vinculados">
                <svg class="w-4 h-4" style="color:#71277a;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                <span>Aprendices</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-black text-white" style="background:#71277a;">{{ $totalAprendices ?? 0 }}</span>
            </a>
            <button onclick="abrirModalAprendiz()"
                    id="btnRegistroAprendices"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm transition hover:opacity-95 shadow-sm text-white"
                    style="background:#39a900;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M19 8v6M22 11h-6"/>
                </svg>
                Registro de aprendices
            </button>
            <button onclick="abrirModalCrear()"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm transition hover:opacity-95 shadow-sm text-white"
                    style="background:#71277a;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/>
                </svg>
                Nuevo Proyecto
            </button>
        </div>
    </div>

    {{-- ALERTA --}}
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
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>
        </svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- BARRA DE FILTROS Y BÚSQUEDA --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('superadmin.proyectos.index') }}" class="flex items-center gap-2.5 flex-wrap flex-1">
            <div class="relative flex-1 min-w-[220px]">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar proyectos por nombre o descripción..."
                       class="w-full pl-9 pr-4 py-2.5 rounded-xl border text-sm outline-none transition focus:border-purple-600 bg-gray-50"
                       style="border-color:#e7e0cc;">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4" style="color:#9a9a8a;"
                     fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                </svg>
            </div>
            <select name="estado" onchange="this.form.submit()"
                    class="px-3.5 py-2.5 rounded-xl border text-sm font-medium outline-none transition focus:border-purple-600 bg-gray-50 cursor-pointer"
                    style="border-color:#e7e0cc;">
                <option value="">Todos los estados</option>
                @foreach($estadoConfig as $key => $ec)
                    <option value="{{ $key }}" {{ request('estado') === $key ? 'selected' : '' }}>{{ $ec['label'] }}</option>
                @endforeach
            </select>
            <select name="orden" onchange="this.form.submit()"
                    class="px-3.5 py-2.5 rounded-xl border text-sm font-medium outline-none transition focus:border-purple-600 bg-gray-50 cursor-pointer"
                    style="border-color:#e7e0cc;">
                <option value="recientes" {{ request('orden','recientes') === 'recientes' ? 'selected' : '' }}>Más recientes</option>
                <option value="nombre"    {{ request('orden') === 'nombre'    ? 'selected' : '' }}>Nombre A-Z</option>
                <option value="avance_desc" {{ request('orden') === 'avance_desc' ? 'selected' : '' }}>Mayor avance</option>
                <option value="avance_asc"  {{ request('orden') === 'avance_asc'  ? 'selected' : '' }}>Menor avance</option>
            </select>
            @if(request()->anyFilled(['search', 'estado', 'orden']))
                <a href="{{ route('superadmin.proyectos.index') }}" class="px-2.5 py-2 text-xs font-bold text-gray-500 hover:text-gray-800">Limpiar</a>
            @endif
        </form>
        <div class="text-xs font-bold px-3.5 py-2 rounded-full shrink-0" style="background:#fdf9ee; color:#71277a; border: 1px solid #e7e0cc;">
            {{ $total }} proyecto{{ $total != 1 ? 's' : '' }} encontrado{{ $total != 1 ? 's' : '' }}
        </div>
    </div>

    {{-- GRID --}}
    @if($proyectos->count())
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @foreach($proyectos as $p)
        @php
            $ec  = $estadoConfig[$p->estado] ?? $estadoConfig['planificado'];
            $pct = (int) ($p->porcentajeAvance ?? 0);
            $barColor = match($p->estado) {
                'completado'  => '#39a900',
                'en_progreso' => '#fdc300',
                'pausado'     => '#9ca3af',
                default       => '#71277a',
            };
        @endphp
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col group">

            {{-- Imagen --}}
            <div class="relative h-44 overflow-hidden" style="background:#f3f0e8;">
                @if($p->imagen)
                    <img src="{{ Storage::url($p->imagen) }}" alt="{{ $p->nombre }}"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                @else
                    <div class="w-full h-full flex items-center justify-center">
                        <svg class="w-16 h-16 opacity-20" fill="none" stroke="currentColor" stroke-width="1" viewBox="0 0 24 24">
                            <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/>
                            <path d="m21 15-5-5L5 21"/>
                        </svg>
                    </div>
                @endif

                {{-- Badge estado --}}
                <span class="absolute top-3 left-3 px-2.5 py-1 rounded-full text-[11px] font-extrabold"
                      style="background:{{ $ec['bg'] }}; color:{{ $ec['color'] }};">
                    {{ $ec['label'] }}
                </span>

                {{-- Acciones hover --}}
                <div class="absolute top-2 right-2 flex gap-1.5 opacity-0 group-hover:opacity-100 transition-opacity">
                    <button onclick="confirmarEliminar({{ $p->id }}, '{{ addslashes($p->nombre) }}')"
                            class="w-7 h-7 rounded-lg flex items-center justify-center shadow-md"
                            style="background:white; color:#ef4444;" title="Eliminar">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Info --}}
            <div class="p-4 flex flex-col flex-1">
                <h3 class="font-extrabold text-sm leading-snug mb-1" style="color:#1c2b16;">{{ $p->nombre }}</h3>

                @if($p->descripcion)
                <p class="text-xs leading-relaxed mb-3 line-clamp-2" style="color:#5a5a4f;">{{ $p->descripcion }}</p>
                @endif

                {{-- Fase actual y qué sigue --}}
                @php
                    $totalFases  = $p->fases->count();
                    $faseActual  = $p->fases->firstWhere('estado', 'en_curso');
                    $faseSigue   = $p->fases->firstWhere('estado', 'pendiente');
                    $hechas      = $p->fases->where('estado', 'completada')->count();
                @endphp
                <div class="mb-3 rounded-xl px-3 py-2 text-[11px] leading-snug" style="background:#faf5ff; border:1px solid #f3e8ff;">
                    @if(!$totalFases)
                        <p class="font-semibold" style="color:#9a9a8a;">Sin fases definidas</p>
                    @elseif($hechas === $totalFases)
                        <p class="font-bold" style="color:#166534;">✓ Todas las fases completadas ({{ $totalFases }})</p>
                    @else
                        <p style="color:#5a5a4f;">
                            <span class="font-bold uppercase tracking-wider text-[10px]" style="color:#71277a;">
                                {{ $faseActual ? 'Va en fase ' . $faseActual->orden . ' de ' . $totalFases : 'Por iniciar · ' . $totalFases . ' fases' }}
                            </span><br>
                            <span class="font-bold" style="color:#1c2b16;">{{ ($faseActual ?? $faseSigue)?->nombre }}</span>
                        </p>
                        @if($faseActual && $faseSigue)
                            <p class="mt-1" style="color:#9a9a8a;">Sigue: {{ $faseSigue->nombre }}</p>
                        @endif
                    @endif
                </div>

                {{-- Tareas del proyecto (módulo Tareas y avances) --}}
                @php
                    $totTareas = $p->tareas->count();
                    $tareasHechas = $p->tareas->where('estado', 'completada')->count();
                    $tareasVencidas = $p->tareas->filter(fn ($t) => $t->estado !== 'completada' && $t->fecha_entrega && $t->fecha_entrega->lt(today()))->count();
                @endphp
                <div class="mb-3 flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-[11px]" style="background:#f0fdf4; border:1px solid #dcfce7;">
                    <span style="color:#1c2b16;">
                        @if($totTareas)
                            <b>Tareas:</b> {{ $tareasHechas }} de {{ $totTareas }} completadas
                            @if($tareasVencidas)<span class="font-bold text-red-600"> · {{ $tareasVencidas }} vencida{{ $tareasVencidas > 1 ? 's' : '' }}</span>@endif
                        @else
                            <span style="color:#9a9a8a;">Sin tareas asignadas</span>
                        @endif
                    </span>
                    @if($totTareas)
                    <a href="{{ route('superadmin.ejecucion.index', ['proyecto_id' => $p->id]) }}" class="font-bold shrink-0 hover:underline" style="color:#166534;">
                        Ver tareas →
                    </a>
                    @endif
                </div>

                {{-- Barra de avance --}}
                <div class="mt-auto">
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-xs font-bold" style="color:#1c2b16;">{{ $pct }}%</span>
                    </div>
                    <div class="w-full h-2 rounded-full overflow-hidden" style="background:#f3f0e8;">
                        <div class="h-full rounded-full transition-all duration-500"
                             style="width:{{ $pct }}%; background:{{ $barColor }};"></div>
                    </div>
                </div>

                {{-- Aprendices asignados badge --}}
                @if($p->aprendices->count() > 0)
                <div class="flex items-center gap-1.5 mt-2.5 text-[11px] font-bold text-emerald-800 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-100 w-fit">
                    <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    <span>{{ $p->aprendices->count() }} aprendiz{{ $p->aprendices->count() != 1 ? 'es' : '' }}</span>
                </div>
                @endif

                {{-- Pie: fecha + responsable --}}
                <div class="flex items-center justify-between mt-3 text-xs" style="color:#9a9a8a;">
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/>
                        </svg>
                        {{ $p->fecha_inicio ? $p->fecha_inicio->locale('es')->isoFormat('D MMM YYYY') : '—' }}
                    </div>
                    <div class="flex items-center gap-1.5">
                        <div class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold text-white shrink-0"
                             style="background:#71277a;">
                            {{ strtoupper(mb_substr($p->responsable->name ?? $p->responsables->first()?->nombre ?? '?', 0, 1)) }}
                        </div>
                        <span class="truncate max-w-[80px]" title="{{ $p->responsables->pluck('nombre')->join(', ') }}">{{ $p->responsable->name ?? $p->responsables->first()?->nombre ?? '—' }}</span>
                        @if($p->responsables->count() > ($p->responsable ? 0 : 1))
                            <span class="text-[10px] font-bold px-1.5 rounded-full bg-purple-50 text-purple-700" title="{{ $p->responsables->pluck('nombre')->join(', ') }}">+{{ $p->responsables->count() - ($p->responsable ? 0 : 1) }}</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Botones footer --}}
            <div class="px-4 pb-4 flex gap-2">
                <button onclick="abrirFases({{ $p->id }})"
                        class="flex-1 py-2 rounded-xl text-xs font-bold transition hover:opacity-90 inline-flex items-center justify-center gap-1.5"
                        style="background:#fdc300; color:#71277a;">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                    Fases y seguimiento
                </button>
                <button onclick="confirmarEliminar({{ $p->id }}, '{{ addslashes($p->nombre) }}')"
                        class="w-9 py-2 rounded-xl flex items-center justify-center transition hover:opacity-90"
                        style="background:#fef2f2; color:#ef4444;">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                    </svg>
                </button>
            </div>
        </div>
        @endforeach
    </div>
    @else
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 px-6 py-20 text-center" style="color:#9a9a8a;">
        <svg class="w-14 h-14 mx-auto mb-4 opacity-30" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <path d="M9.5 3h5l1 5-3.5 9h0l-3.5-9 1-5Z"/><path d="M6 21h12"/>
        </svg>
        <p class="text-sm font-semibold">No hay proyectos registrados</p>
        <p class="text-xs mt-1">Crea el primer proyecto con el botón "Nuevo Proyecto".</p>
    </div>
    @endif
</div>

{{-- ══ MODAL CREAR ══════════════════════════════════ --}}
<div id="modalForm" class="fixed inset-0 z-50 hidden items-center justify-center p-4" style="background:rgba(0,0,0,0.5);">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl max-h-[95vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between px-7 py-5 border-b sticky top-0 bg-white z-10" style="border-color:#f3f0e8;">
            <h2 id="modalTitle" class="text-lg font-extrabold" style="color:#1c2b16;">Nuevo Proyecto</h2>
            <button onclick="cerrarModal()" class="w-8 h-8 rounded-lg flex items-center justify-center hover:bg-gray-100" style="color:#9a9a8a;">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="formProyecto" method="POST" enctype="multipart/form-data" class="px-7 py-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">

            @if($errors->any())
            <div class="px-4 py-3 rounded-xl text-sm" style="background:#fef2f2; border:1px solid #fca5a5; color:#991b1b;">
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
            @endif

            <div>
                <label class="block text-sm font-semibold mb-1.5" style="color:#1c2b16;">Nombre <span style="color:#ef4444;">*</span></label>
                <input type="text" name="nombre" id="inpNombre" required placeholder="Ej: Renovación de Cafetales"
                       pattern="^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ].*"
                       title="El nombre del proyecto debe comenzar con una letra y no puede comenzar con números"
                       oninput="if(/^[0-9]/.test(this.value)){ this.setCustomValidity('No puede comenzar con números'); this.reportValidity(); } else { this.setCustomValidity(''); } this.value = this.value.replace(/^[0-9]+/, '');"
                       class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none"
                       style="border-color:#e7e0cc; background:#fafafa;">
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5" style="color:#1c2b16;">Descripción</label>
                <textarea name="descripcion" id="inpDescripcion" rows="2"
                          class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none resize-none"
                          style="border-color:#e7e0cc; background:#fafafa;"></textarea>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5" style="color:#1c2b16;">Objetivos</label>
                <textarea name="objetivos" id="inpObjetivos" rows="2"
                          class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none resize-none"
                          style="border-color:#e7e0cc; background:#fafafa;"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5" style="color:#1c2b16;">Estado <span style="color:#ef4444;">*</span></label>
                    <select name="estado" id="inpEstado" required
                            class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none"
                            style="border-color:#e7e0cc; background:#fafafa;">
                        <option value="planificado">Planificado</option>
                        <option value="en_progreso">En Progreso</option>
                        <option value="completado">Completado</option>
                        <option value="pausado">Pausado</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5" style="color:#1c2b16;">Avance</label>
                    <input type="hidden" name="porcentajeAvance" value="0">
                    <p class="px-4 py-2.5 rounded-xl border text-xs" style="border-color:#e7e0cc; background:#f3f0e8; color:#5a5a4f;">
                        Se calcula solo con las fases completadas.
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5" style="color:#1c2b16;">Fecha inicio</label>
                    <input type="date" name="fecha_inicio" id="inpFechaInicio"
                           class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none"
                           style="border-color:#e7e0cc; background:#fafafa;">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5" style="color:#1c2b16;">Fecha fin</label>
                    <input type="date" name="fecha_fin" id="inpFechaFin"
                           class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none"
                           style="border-color:#e7e0cc; background:#fafafa;">
                </div>
                <div class="col-span-2">
                    <label class="block text-sm font-semibold mb-1.5" style="color:#1c2b16;">Usuario a cargo <span class="text-xs font-normal text-gray-400">(quien lo gestiona en el sistema)</span></label>
                    <select data-buscable name="responsable_id" id="inpResponsable"
                            class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none"
                            style="border-color:#e7e0cc; background:#fafafa;">
                        <option value="">Sin asignar</option>
                        @foreach($usuarios as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Responsables del proyecto (como los contactos de proveedor) --}}
            <div>
                <div class="flex items-center justify-between gap-2 pb-2 border-b" style="border-color:#f3f0e8;">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-purple-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span class="text-xs font-bold uppercase tracking-wider" style="color:#71277a;">Responsables del proyecto</span>
                        <span id="responsablesContador" class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-purple-50 text-purple-700">0</span>
                    </div>
                    <button type="button" onclick="agregarResponsable()"
                            class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-lg border border-purple-200 text-purple-700 bg-purple-50 hover:bg-purple-100 transition"
                            title="Registrar una persona responsable">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        <span>Registrar responsable</span>
                    </button>
                </div>
                <p class="text-[11px] text-gray-500 mt-1">Nombres de las personas a cargo del proyecto (opcional).</p>
                <div class="mt-3 rounded-xl border overflow-hidden" style="border-color:#f3f0e8;">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[11px] font-bold uppercase tracking-wider" style="background:#fafafa; color:#9a9a8a;">
                                <th class="px-3 py-2">Nombre del responsable</th>
                                <th class="px-2 py-2 w-10"></th>
                            </tr>
                        </thead>
                        <tbody id="responsablesBody"></tbody>
                    </table>
                    <div id="responsablesVacio" class="px-4 py-5 text-center text-xs" style="color:#9a9a8a;">
                        Sin responsables. Usa <strong style="color:#71277a;">+ Registrar responsable</strong> para agregar uno.
                    </div>
                </div>
                @if($errors->has('responsables') || collect($errors->keys())->contains(fn($k) => str_starts_with($k, 'responsables.')))
                    <p class="text-xs mt-1 font-semibold text-red-500">Revisa los datos de los responsables.</p>
                @endif
            </div>

            {{-- Aprendices vinculados al proyecto (Múltiples) --}}
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-sm font-semibold" style="color:#1c2b16;">
                        Aprendices vinculados al proyecto
                    </label>
                    <span id="aprendicesCountBadge" class="text-[11px] font-bold px-2 py-0.5 rounded-full" style="background:#f3e8ff; color:#71277a;">
                        0 seleccionados
                    </span>
                </div>
                <p class="text-xs text-gray-500 mb-2">Selecciona los aprendices registrados que participarán en este proyecto (puedes agregar todos los que desees):</p>

                <div class="border rounded-2xl p-3 bg-gray-50/70" style="border-color:#e7e0cc;">
                    {{-- Buscador rápido de aprendices --}}
                    <div class="relative mb-2.5">
                        <input type="text" id="busquedaAprendizModal" oninput="filtrarAprendicesModal(this.value)"
                               placeholder="Filtrar por nombre, documento o ficha..."
                               class="w-full pl-8 pr-3 py-1.5 rounded-xl border text-xs outline-none bg-white transition focus:border-green-600"
                               style="border-color:#e7e0cc;">
                        <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                        </svg>
                    </div>

                    {{-- Botones selección rápida --}}
                    <div class="flex items-center justify-between text-[11px] mb-2 px-1">
                        <button type="button" onclick="seleccionarTodosAprendices(true)" class="font-bold text-emerald-700 hover:underline">
                            Seleccionar todos
                        </button>
                        <button type="button" onclick="seleccionarTodosAprendices(false)" class="font-bold text-gray-500 hover:underline">
                            Deseleccionar todos
                        </button>
                    </div>

                    {{-- Lista con scroll --}}
                    <div id="listaAprendicesCheckboxes" class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                        @forelse($aprendices as $ap)
                        <label class="item-aprendiz flex items-start gap-2.5 p-2 rounded-xl bg-white border border-transparent hover:border-emerald-300 hover:bg-emerald-50/30 transition cursor-pointer has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/60"
                               data-search="{{ strtolower($ap->nombre_completo . ' ' . $ap->numero_documento . ' ' . $ap->ficha_programa . ' ' . $ap->programa_formacion) }}">
                            <input type="checkbox" name="aprendices[]" value="{{ $ap->id }}"
                                   id="chk_aprendiz_{{ $ap->id }}"
                                   onchange="actualizarContadorAprendices()"
                                   class="chk-aprendiz mt-0.5 rounded text-emerald-600 focus:ring-emerald-500 border-gray-300">
                            <div class="flex-1 min-w-0">
                                <div class="font-bold text-xs truncate" style="color:#1c2b16;">
                                    {{ $ap->nombre_completo }}
                                </div>
                                <div class="text-[10.5px] text-gray-500 flex items-center gap-1.5 flex-wrap mt-0.5">
                                    <span class="font-semibold">{{ $ap->tipo_documento }}: {{ $ap->numero_documento }}</span>
                                    <span>•</span>
                                    <span>Ficha: <strong>{{ $ap->ficha_programa }}</strong></span>
                                    <span>•</span>
                                    <span class="text-emerald-700 font-semibold truncate max-w-[180px]">{{ $ap->programa_completo }}</span>
                                </div>
                            </div>
                        </label>
                        @empty
                        <div class="text-center py-5 text-xs text-gray-400">
                            <p class="font-bold text-gray-500">No hay aprendices registrados aún</p>
                            <p class="text-[11px] mt-0.5">Usa el botón "Registro de aprendices" para agregar aprendices al sistema.</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5" style="color:#1c2b16;">Imagen</label>
                <div id="imgPreviewWrap" class="hidden mb-2">
                    <img id="imgPreview" src="" alt="" class="h-24 rounded-xl object-cover border" style="border-color:#e7e0cc;">
                </div>
                <label class="flex items-center gap-3 cursor-pointer px-4 py-3 rounded-xl border border-dashed hover:border-green-500 transition"
                       style="border-color:#e7e0cc; background:#fafafa;">
                    <svg class="w-5 h-5 shrink-0" style="color:#9a9a8a;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    <span class="text-sm" style="color:#9a9a8a;" id="imgLabel">Selecciona una imagen</span>
                    <input type="file" name="imagen" id="inpImagen" accept="image/*" class="hidden"
                           onchange="previewImg(this)">
                </label>
            </div>

            <div class="flex items-center gap-3 pt-2 border-t" style="border-color:#f3f0e8;">
                <button type="submit" id="btnGuardar"
                        class="flex-1 py-3 rounded-xl font-bold text-sm text-white hover:opacity-90"
                        style="background:#71277a;">Crear proyecto</button>
                <button type="button" onclick="cerrarModal()"
                        class="flex-1 py-3 rounded-xl font-bold text-sm border hover:bg-gray-50"
                        style="border-color:#e7e0cc; color:#5a5a4f;">Cancelar</button>
            </div>
        </form>
    </div>
</div>

{{-- ══ MODAL CONFIRMAR ELIMINAR ══════════════════════════════ --}}
<div id="modalEliminar" class="fixed inset-0 z-[60] hidden items-center justify-center p-4" style="background:rgba(0,0,0,0.6);">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-7 text-center" onclick="event.stopPropagation()">
        <div class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4" style="background:#fef2f2;">
            <svg class="w-7 h-7" style="color:#ef4444;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
            </svg>
        </div>
        <h3 class="text-lg font-extrabold mb-2" style="color:#1c2b16;">¿Eliminar proyecto?</h3>
        <p id="eliminarNombre" class="text-sm font-semibold mb-1" style="color:#71277a;"></p>
        <p class="text-sm mb-6" style="color:#5a5a4f;">Esta acción no se puede deshacer.</p>
        <form id="formEliminar" method="POST">
            @csrf @method('DELETE')
            <div class="flex gap-3">
                <button type="submit" class="flex-1 py-3 rounded-xl font-bold text-sm text-white hover:opacity-90" style="background:#ef4444;">Sí, eliminar</button>
                <button type="button" onclick="cerrarEliminar()" class="flex-1 py-3 rounded-xl font-bold text-sm border hover:bg-gray-50" style="border-color:#e7e0cc; color:#5a5a4f;">Cancelar</button>
            </div>
        </form>
    </div>
</div>

{{-- ══ MODAL FASES DEL PROYECTO ═══════════════════════════════ --}}
@php
    $fasesData = $proyectos->mapWithKeys(fn ($p) => [$p->id => [
        'id'     => $p->id,
        'nombre' => $p->nombre,
        'estado' => $p->estado,
        'avance' => (int) ($p->porcentajeAvance ?? 0),
        'responsables' => $p->responsables->map->only(['id', 'nombre'])->values(),
        'fases'  => $p->fases->map(fn ($f) => [
            'id'           => $f->id,
            'orden'        => $f->orden,
            'nombre'       => $f->nombre,
            'que_toca'     => $f->que_toca,
            'responsable'  => $f->responsable->nombre ?? null,
            'fecha_limite' => $f->fecha_limite?->format('d/m/Y'),
            'vencida'      => $f->vencida,
            'estado'       => $f->estado,
            'iniciada'     => $f->iniciada_at?->format('d/m/Y'),
            'completada'   => $f->completada_at?->format('d/m/Y'),
        ])->values(),
    ]]);
@endphp
<div id="modalFases" class="fixed inset-0 z-50 hidden items-center justify-center p-4" style="background:rgba(0,0,0,0.5);">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl max-h-[95vh] flex flex-col overflow-hidden" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between px-7 py-5 border-b shrink-0" style="border-color:#f3f0e8; background:#faf5ff;">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="background:#f3e8ff; color:#71277a;">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-wider" style="color:#71277a;">Fases del proyecto</p>
                    <h2 id="fasesTitulo" class="text-lg font-extrabold truncate" style="color:#1c2b16;"></h2>
                </div>
            </div>
            <button onclick="cerrarFases()" class="w-8 h-8 rounded-lg flex items-center justify-center hover:bg-white" style="color:#9a9a8a;">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="px-7 py-5 overflow-y-auto space-y-5">
            @if($errors->any() && session('fases_proyecto'))
            <div class="px-4 py-3 rounded-xl text-sm" style="background:#fef2f2; border:1px solid #fca5a5; color:#991b1b;">
                <ul class="list-disc list-inside text-xs space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
            @endif

            {{-- Resumen: en qué fase va y qué toca --}}
            <div id="fasesResumen"></div>

            {{-- Tabla de fases --}}
            <div id="fasesTablaWrap"></div>

            {{-- Responsables del proyecto --}}
            <div class="rounded-2xl border p-4" style="border-color:#e7e0cc;">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-4 h-4 text-purple-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <p class="text-sm font-extrabold" style="color:#1c2b16;">Responsables del proyecto</p>
                    <span id="fasesRespContador" class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-purple-50 text-purple-700">0</span>
                </div>
                <div id="fasesRespLista"></div>
                <form id="formNuevoResponsable" method="POST" class="mt-3 grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
                    @csrf
                    <input type="hidden" name="_form" value="responsable">
                    <div class="md:col-span-9">
                        <label class="block text-[11px] font-bold uppercase tracking-wider mb-1" style="color:#9a9a8a;">Nombre del responsable *</label>
                        <input type="text" name="nombre" required minlength="3" maxlength="150" placeholder="Ej. Carlos Pérez"
                               value="{{ session('fases_proyecto') && old('_form') === 'responsable' ? old('nombre') : '' }}"
                               oninput="this.value = this.value.replace(/^[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ]+/, '').replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s\-\.']/g, '')"
                               class="w-full px-3 py-2 rounded-xl border text-sm outline-none bg-white" style="border-color:#e7e0cc;">
                    </div>
                    <div class="md:col-span-3">
                        <button type="submit" class="w-full py-2 rounded-xl text-sm font-bold text-purple-700 border border-purple-200 bg-purple-50 hover:bg-purple-100">+ Registrar</button>
                    </div>
                </form>
            </div>

            {{-- Agregar fase --}}
            <form id="formNuevaFase" method="POST" class="rounded-2xl border p-4" style="border-color:#e7e0cc; background:#fafafa;">
                @csrf
                <p class="text-sm font-extrabold mb-3" style="color:#1c2b16;">+ Agregar fase</p>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="md:col-span-3">
                        <label class="block text-[11px] font-bold uppercase tracking-wider mb-1" style="color:#9a9a8a;">Fase *</label>
                        <input type="text" name="nombre" required minlength="3" maxlength="150" value="{{ session('fases_proyecto') && old('_form') !== 'responsable' ? old('nombre') : '' }}"
                               placeholder="Ej: Prueba de campo"
                               class="w-full px-3 py-2 rounded-xl border text-sm outline-none bg-white" style="border-color:#e7e0cc;">
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-[11px] font-bold uppercase tracking-wider mb-1" style="color:#9a9a8a;">Qué toca hacer</label>
                        <input type="text" name="que_toca" maxlength="1000" value="{{ session('fases_proyecto') ? old('que_toca') : '' }}"
                               placeholder="Actividades o entregables de la fase"
                               class="w-full px-3 py-2 rounded-xl border text-sm outline-none bg-white" style="border-color:#e7e0cc;">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider mb-1" style="color:#9a9a8a;">Responsable</label>
                        <select data-buscable name="proyecto_responsable_id" id="selResponsableFase" class="w-full px-3 py-2 rounded-xl border text-sm outline-none bg-white" style="border-color:#e7e0cc;">
                            <option value="">Sin asignar</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider mb-1" style="color:#9a9a8a;">Fecha límite</label>
                        <input type="date" name="fecha_limite" class="w-full px-3 py-2 rounded-xl border text-sm outline-none bg-white" style="border-color:#e7e0cc;">
                    </div>
                    <div class="md:col-span-1 flex items-end">
                        <button type="submit" class="w-full py-2 rounded-xl text-sm font-bold text-white hover:opacity-90" style="background:#71277a;">Agregar</button>
                    </div>
                </div>
                <p class="text-[11px] mt-2" style="color:#9a9a8a;">Las fases no se editan. Si una fase pendiente quedó mal, quítala y agrégala de nuevo.</p>
            </form>
        </div>
    </div>
</div>

{{-- Formulario oculto para las acciones de las fases + confirmación --}}
<form id="formAccionFase" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="_method" id="formAccionFaseMetodo" value="PATCH">
</form>
<div id="modalConfirmarFase" class="fixed inset-0 z-[70] hidden items-center justify-center p-4" style="background:rgba(0,0,0,0.55);">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-7 text-center" onclick="event.stopPropagation()">
        <div id="confFaseIcono" class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-4"></div>
        <h3 id="confFaseTitulo" class="text-lg font-extrabold mb-2" style="color:#1c2b16;"></h3>
        <p id="confFaseMensaje" class="text-sm mb-6" style="color:#5a5a4f;"></p>
        <div class="flex gap-3">
            <button type="button" id="confFaseBoton" onclick="enviarAccionFase()" class="flex-1 py-3 rounded-xl font-bold text-sm text-white hover:opacity-90"></button>
            <button type="button" onclick="cerrarConfirmarFase()" class="flex-1 py-3 rounded-xl font-bold text-sm border hover:bg-gray-50" style="border-color:#e7e0cc; color:#5a5a4f;">Cancelar</button>
        </div>
    </div>
</div>

<script>
function abrirModal(id) {
    document.getElementById(id).classList.remove('hidden');
    document.getElementById(id).classList.add('flex');
    document.body.style.overflow = 'hidden';
}
function cerrarModal() {
    document.getElementById('modalForm').classList.add('hidden');
    document.getElementById('modalForm').classList.remove('flex');
    document.body.style.overflow = '';
}
function cerrarEliminar() {
    document.getElementById('modalEliminar').classList.add('hidden');
    document.getElementById('modalEliminar').classList.remove('flex');
    document.body.style.overflow = '';
}
document.getElementById('modalForm').addEventListener('click', function(e) { if (e.target === this) cerrarModal(); });
document.getElementById('modalEliminar').addEventListener('click', function(e) { if (e.target === this) cerrarEliminar(); });

function abrirModalCrear() {
    document.getElementById('modalTitle').textContent     = 'Nuevo Proyecto';
    document.getElementById('btnGuardar').textContent     = 'Crear proyecto';
    document.getElementById('formProyecto').action        = '{{ route("superadmin.proyectos.store") }}';
    document.getElementById('formMethod').value           = 'POST';
    document.getElementById('inpNombre').value            = '';
    document.getElementById('inpDescripcion').value       = '';
    document.getElementById('inpObjetivos').value         = '';
    document.getElementById('inpEstado').value            = 'planificado';
    document.getElementById('inpFechaInicio').value       = '';
    document.getElementById('inpFechaFin').value          = '';
    document.getElementById('inpResponsable').value       = '';
    document.getElementById('imgPreviewWrap').classList.add('hidden');
    document.querySelectorAll('.chk-aprendiz').forEach(cb => cb.checked = false);
    actualizarContadorAprendices();
    if (document.getElementById('busquedaAprendizModal')) {
        document.getElementById('busquedaAprendizModal').value = '';
        filtrarAprendicesModal('');
    }
    limpiarResponsables();
    abrirModal('modalForm');
}

const FASES_PROYECTOS = @json($fasesData);
const URL_FASES = '{{ url('superadmin/proyectos') }}';
let faseProyectoActual = null;

function escF(t) {
    return String(t ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

const ESTADO_FASE = {
    pendiente:  { label: 'Pendiente',  bg: '#f3f0e8', color: '#5a5a4f' },
    en_curso:   { label: 'En curso',   bg: '#fef3c7', color: '#92400e' },
    completada: { label: 'Completada', bg: '#dcfce7', color: '#166534' },
};

function abrirFases(id) {
    const p = FASES_PROYECTOS[id];
    if (!p) return;
    faseProyectoActual = p;
    document.getElementById('fasesTitulo').textContent = p.nombre;
    document.getElementById('formNuevaFase').action = `${URL_FASES}/${p.id}/fases`;
    pintarResponsablesFases(p);
    // El responsable de la fase se elige entre los responsables registrados del proyecto
    const sel = document.getElementById('selResponsableFase');
    const respViejo = @json(session('fases_proyecto') ? old('proyecto_responsable_id') : null);
    sel.innerHTML = (p.responsables.length ? '<option value="">Sin asignar</option>' : '<option value="">Primero registra responsables arriba</option>')
        + p.responsables.map(r => `<option value="${r.id}" ${String(respViejo) === String(r.id) ? 'selected' : ''}>${escF(r.nombre)}</option>`).join('');
    sel.disabled = !p.responsables.length;

    const fases = p.fases;
    const total = fases.length;
    const hechas = fases.filter(f => f.estado === 'completada').length;
    const actual = fases.find(f => f.estado === 'en_curso');
    const pendientes = fases.filter(f => f.estado === 'pendiente');
    const siguiente = actual ? pendientes.find(f => f.orden > actual.orden) : pendientes[0];
    const pct = total ? Math.round(hechas * 100 / total) : p.avance;

    // ── Resumen ──
    let resumen;
    if (!total) {
        resumen = `
        <div class="rounded-2xl border border-dashed p-6 text-center" style="border-color:#d8b4fe; background:#faf5ff;">
            <p class="text-sm font-bold" style="color:#1c2b16;">Este proyecto aún no tiene fases.</p>
            <p class="text-xs mt-1" style="color:#5a5a4f;">Agrégalas con el formulario <strong>+ Agregar fase</strong> de abajo, en el orden en que se van a hacer.</p>
        </div>`;
    } else {
        const tarjeta = (titulo, fase, color, vacio) => `
            <div class="rounded-2xl border p-4" style="border-color:${color}33; background:${color}0d;">
                <p class="text-[10px] font-bold uppercase tracking-wider" style="color:${color};">${titulo}</p>
                ${fase ? `
                    <p class="text-sm font-extrabold mt-1" style="color:#1c2b16;">Fase ${fase.orden}: ${escF(fase.nombre)}</p>
                    <p class="text-xs mt-1" style="color:#5a5a4f;">${fase.que_toca ? escF(fase.que_toca) : '<span class="italic">Sin descripción</span>'}</p>
                    ${fase.fecha_limite ? `<p class="text-[11px] mt-1.5 font-semibold" style="color:${fase.vencida ? '#dc2626' : '#9a9a8a'};">${fase.vencida ? 'Vencida · ' : 'Fecha límite: '}${fase.fecha_limite}</p>` : ''}
                ` : `<p class="text-sm font-semibold mt-1" style="color:#9a9a8a;">${vacio}</p>`}
            </div>`;
        resumen = `
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="rounded-2xl border p-4" style="border-color:#f3f0e8;">
                <p class="text-[10px] font-bold uppercase tracking-wider" style="color:#9a9a8a;">Avance</p>
                <p class="text-2xl font-extrabold mt-0.5" style="color:#1c2b16;">${pct}%</p>
                <div class="w-full h-2 rounded-full overflow-hidden mt-1.5" style="background:#f3f0e8;">
                    <div class="h-full rounded-full" style="width:${pct}%; background:#39a900;"></div>
                </div>
                <p class="text-[11px] mt-1.5" style="color:#5a5a4f;">${hechas} de ${total} fases completadas</p>
            </div>
            ${tarjeta(actual ? 'Va en · lo que toca ahora' : (hechas === total ? 'Proyecto' : 'Por iniciar'), actual,
                      '#d97706', hechas === total ? '✓ Todas las fases completadas' : 'Ninguna fase en curso. Inicia la siguiente.')}
            ${tarjeta('Después sigue', siguiente, '#71277a', hechas === total ? '—' : 'Es la última fase')}
        </div>`;
    }
    document.getElementById('fasesResumen').innerHTML = resumen;

    // ── Tabla ──
    if (!total) { document.getElementById('fasesTablaWrap').innerHTML = ''; abrirModal('modalFases'); return; }
    const filas = fases.map(f => {
        const ef = ESTADO_FASE[f.estado];
        const esActual = f.estado === 'en_curso';
        const puedeIniciar = f.estado === 'pendiente' && !actual && f === pendientes[0];
        let accion = '';
        if (esActual) {
            accion = `<button type="button" onclick="accionFase('completar', ${f.id})" class="px-3 py-1.5 rounded-lg text-xs font-bold text-white hover:opacity-90" style="background:#39a900;">✓ Completar</button>`;
        } else if (puedeIniciar) {
            accion = `<button type="button" onclick="accionFase('iniciar', ${f.id})" class="px-3 py-1.5 rounded-lg text-xs font-bold hover:opacity-90" style="background:#fdc300; color:#71277a;">▶ Iniciar</button>`;
        } else if (f.estado === 'completada') {
            accion = `<span class="text-[11px] font-semibold" style="color:#166534;">${f.completada ? 'el ' + f.completada : ''}</span>`;
        }
        if (f.estado === 'pendiente') {
            accion += `<button type="button" onclick="accionFase('quitar', ${f.id})" title="Quitar fase" class="ml-1.5 w-7 h-7 inline-flex items-center justify-center rounded-lg align-middle" style="background:#fef2f2; color:#ef4444;">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg></button>`;
        }
        return `
        <tr class="border-t" style="border-color:#f3f0e8; ${esActual ? 'background:#fffbeb;' : ''}">
            <td class="px-3 py-3 text-center">
                <span class="w-7 h-7 inline-flex items-center justify-center rounded-full text-xs font-extrabold"
                      style="${f.estado === 'completada' ? 'background:#39a900;color:white;' : (esActual ? 'background:#fdc300;color:#71277a;' : 'background:#f3f0e8;color:#9a9a8a;')}">
                    ${f.estado === 'completada' ? '✓' : f.orden}</span>
            </td>
            <td class="px-3 py-3">
                <p class="font-bold text-sm" style="color:#1c2b16;">${escF(f.nombre)}</p>
                ${esActual ? '<p class="text-[10px] font-bold uppercase tracking-wider" style="color:#d97706;">← Fase actual</p>' : ''}
            </td>
            <td class="px-3 py-3 text-xs" style="color:#5a5a4f;">${f.que_toca ? escF(f.que_toca) : '<span style="color:#c9c2a8;">—</span>'}</td>
            <td class="px-3 py-3 text-xs" style="color:#5a5a4f;">${escF(f.responsable || '—')}</td>
            <td class="px-3 py-3 text-xs whitespace-nowrap" style="color:${f.vencida ? '#dc2626' : '#5a5a4f'}; ${f.vencida ? 'font-weight:700;' : ''}">${f.fecha_limite || '—'}${f.vencida ? '<br><span class="text-[10px]">Vencida</span>' : ''}</td>
            <td class="px-3 py-3"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold whitespace-nowrap" style="background:${ef.bg}; color:${ef.color};">${ef.label}</span></td>
            <td class="px-3 py-3 text-right whitespace-nowrap">${accion}</td>
        </tr>`;
    }).join('');
    document.getElementById('fasesTablaWrap').innerHTML = `
        <div class="rounded-2xl border overflow-x-auto" style="border-color:#f3f0e8;">
            <table class="w-full text-left">
                <thead style="background:#fafafa;">
                    <tr class="text-[11px] font-bold uppercase tracking-wider" style="color:#9a9a8a;">
                        <th class="px-3 py-2.5 text-center w-12">#</th>
                        <th class="px-3 py-2.5">Fase</th>
                        <th class="px-3 py-2.5">Qué toca</th>
                        <th class="px-3 py-2.5">Responsable</th>
                        <th class="px-3 py-2.5">Fecha límite</th>
                        <th class="px-3 py-2.5">Estado</th>
                        <th class="px-3 py-2.5 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody>${filas}</tbody>
            </table>
        </div>`;
    abrirModal('modalFases');
}

// ── Responsables del proyecto (filas como los contactos de proveedor) ──
let responsableIndex = 0;

function actualizarResponsablesUI() {
    const n = document.querySelectorAll('#responsablesBody tr').length;
    document.getElementById('responsablesContador').textContent = n;
    document.getElementById('responsablesVacio').classList.toggle('hidden', n > 0);
}

function agregarResponsable(r = {}) {
    const i = responsableIndex++;
    const tr = document.createElement('tr');
    tr.className = 'border-t';
    tr.style.borderColor = '#f3f0e8';
    tr.innerHTML = `
        <td class="px-2 py-2"><input type="text" name="responsables[${i}][nombre]" value="${escF(r.nombre)}" required
               minlength="3" maxlength="150" placeholder="Ej. Carlos Pérez"
               oninput="this.value = this.value.replace(/^[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ]+/, '').replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s\-\.']/g, '')"
               class="w-full px-2.5 py-2 rounded-lg border text-xs outline-none bg-white focus:border-green-600" style="border-color:#e7e0cc;"></td>
        <td class="px-2 py-2 text-center">
            <button type="button" onclick="this.closest('tr').remove(); actualizarResponsablesUI();"
                    class="w-7 h-7 rounded-lg inline-flex items-center justify-center hover:scale-110 transition" style="background:#fef2f2; color:#ef4444;" title="Quitar responsable">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </td>`;
    document.getElementById('responsablesBody').appendChild(tr);
    actualizarResponsablesUI();
    if (!r.nombre) tr.querySelector('input').focus();
}

function limpiarResponsables() {
    document.getElementById('responsablesBody').innerHTML = '';
    actualizarResponsablesUI();
}

/** Lista de responsables dentro de la ventana de fases. */
function pintarResponsablesFases(p) {
    const lista = p.responsables || [];
    document.getElementById('fasesRespContador').textContent = lista.length;
    document.getElementById('formNuevoResponsable').action = `${URL_FASES}/${p.id}/responsables`;
    document.getElementById('fasesRespLista').innerHTML = !lista.length
        ? '<p class="text-xs py-2" style="color:#9a9a8a;">Aún no hay responsables registrados. Regístralos con el formulario de abajo.</p>'
        : `<div class="flex flex-wrap gap-2">${lista.map(r => `
            <span class="inline-flex items-center gap-1.5 pl-3 pr-1 py-1 rounded-full text-sm font-semibold border" style="border-color:#e9d5ff; background:#faf5ff; color:#1c2b16;">
                ${escF(r.nombre)}
                <button type="button" onclick="quitarResponsable(${r.id})" title="Quitar responsable"
                        class="w-6 h-6 inline-flex items-center justify-center rounded-full hover:bg-red-100" style="color:#ef4444;">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </span>`).join('')}</div>`;
}

function quitarResponsable(id) {
    const r = faseProyectoActual.responsables.find(x => x.id === id);
    const f = document.getElementById('formAccionFase');
    f.action = `${URL_FASES}/${faseProyectoActual.id}/responsables/${id}`;
    document.getElementById('formAccionFaseMetodo').value = 'DELETE';
    const icono = document.getElementById('confFaseIcono');
    icono.textContent = '✕';
    icono.style.cssText = 'background:#fef2f2; color:#ef4444; font-size:1.5rem; font-weight:800;';
    document.getElementById('confFaseTitulo').textContent = `¿Quitar a ${r.nombre}?`;
    document.getElementById('confFaseMensaje').textContent = 'Dejará de figurar como responsable de este proyecto.';
    const boton = document.getElementById('confFaseBoton');
    boton.textContent = 'Sí, quitar';
    boton.style.background = '#ef4444';
    document.getElementById('modalConfirmarFase').classList.remove('hidden');
    document.getElementById('modalConfirmarFase').classList.add('flex');
}

function cerrarFases() {
    document.getElementById('modalFases').classList.add('hidden');
    document.getElementById('modalFases').classList.remove('flex');
    document.body.style.overflow = '';
}

function accionFase(tipo, faseId) {
    const fase = faseProyectoActual.fases.find(x => x.id === faseId);
    const base = `${URL_FASES}/${faseProyectoActual.id}/fases/${faseId}`;
    const cfg = {
        iniciar:   { url: `${base}/iniciar`,   metodo: 'PATCH',  color: '#d97706', bg: '#fef3c7', icono: '▶', boton: 'Sí, iniciar',
                     titulo: `¿Iniciar la fase ${fase.orden}?`, mensaje: `"${fase.nombre}" quedará como la fase actual del proyecto.` },
        completar: { url: `${base}/completar`, metodo: 'PATCH',  color: '#39a900', bg: '#dcfce7', icono: '✓', boton: 'Sí, completar',
                     titulo: `¿Completar "${fase.nombre}"?`, mensaje: 'La siguiente fase pendiente quedará en curso automáticamente. Esta acción no se puede deshacer.' },
        quitar:    { url: base,                metodo: 'DELETE', color: '#ef4444', bg: '#fef2f2', icono: '✕', boton: 'Sí, quitar',
                     titulo: `¿Quitar la fase "${fase.nombre}"?`, mensaje: 'La fase se elimina del proyecto y las demás se renumeran.' },
    }[tipo];
    const f = document.getElementById('formAccionFase');
    f.action = cfg.url;
    document.getElementById('formAccionFaseMetodo').value = cfg.metodo;
    const icono = document.getElementById('confFaseIcono');
    icono.textContent = cfg.icono;
    icono.style.cssText = `background:${cfg.bg}; color:${cfg.color}; font-size:1.5rem; font-weight:800;`;
    document.getElementById('confFaseTitulo').textContent = cfg.titulo;
    document.getElementById('confFaseMensaje').textContent = cfg.mensaje;
    const boton = document.getElementById('confFaseBoton');
    boton.textContent = cfg.boton;
    boton.style.background = cfg.color;
    document.getElementById('modalConfirmarFase').classList.remove('hidden');
    document.getElementById('modalConfirmarFase').classList.add('flex');
}

function cerrarConfirmarFase() {
    document.getElementById('modalConfirmarFase').classList.add('hidden');
    document.getElementById('modalConfirmarFase').classList.remove('flex');
}

function enviarAccionFase() {
    document.getElementById('confFaseBoton').disabled = true;
    document.getElementById('formAccionFase').submit();
}

document.getElementById('modalFases').addEventListener('click', function(e) { if (e.target === this) cerrarFases(); });
document.getElementById('modalConfirmarFase').addEventListener('click', function(e) { if (e.target === this) cerrarConfirmarFase(); });

function actualizarContadorAprendices() {
    const total = document.querySelectorAll('.chk-aprendiz:checked').length;
    const badge = document.getElementById('aprendicesCountBadge');
    if (badge) {
        badge.textContent = total + ' seleccionado' + (total !== 1 ? 's' : '');
    }
}

function seleccionarTodosAprendices(marcar) {
    document.querySelectorAll('.item-aprendiz:not(.hidden) .chk-aprendiz').forEach(cb => {
        cb.checked = marcar;
    });
    actualizarContadorAprendices();
}

document.getElementById('inpFechaInicio')?.addEventListener('change', function() {
    if (this.value) {
        document.getElementById('inpFechaFin').min = this.value;
    }
});

document.getElementById('formProyecto')?.addEventListener('submit', function(e) {
    const nombre = document.getElementById('inpNombre').value.trim();
    if (!nombre) {
        e.preventDefault();
        alert('El nombre del proyecto es obligatorio.');
        return false;
    }
    const ini = document.getElementById('inpFechaInicio').value;
    const fin = document.getElementById('inpFechaFin').value;
    if (ini && fin && fin < ini) {
        e.preventDefault();
        alert('La fecha de fin no puede ser anterior a la fecha de inicio.');
        return false;
    }
});

function filtrarAprendicesModal(q) {
    const query = q.toLowerCase().trim();
    document.querySelectorAll('.item-aprendiz').forEach(item => {
        const searchData = item.getAttribute('data-search') || '';
        if (!query || searchData.includes(query)) {
            item.classList.remove('hidden');
        } else {
            item.classList.add('hidden');
        }
    });
}

function confirmarEliminar(id, nombre) {
    document.getElementById('formEliminar').action    = '/superadmin/proyectos/' + id;
    document.getElementById('eliminarNombre').textContent = nombre;
    abrirModal('modalEliminar');
}

function previewImg(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('imgPreview').src = e.target.result;
            document.getElementById('imgPreviewWrap').classList.remove('hidden');
            document.getElementById('imgLabel').textContent = input.files[0].name;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

@if($errors->hasAny(['nombre_completo', 'tipo_documento', 'numero_documento', 'genero', 'rh', 'eps', 'telefono', 'correo_electronico', 'tipo_programa', 'programa_formacion', 'ficha_programa', 'semillero', 'nombre_proyecto', 'instructor_lider_asesores']))
    document.addEventListener('DOMContentLoaded', () => abrirModalAprendiz());
@elseif(session('fases_proyecto'))
    document.addEventListener('DOMContentLoaded', () => abrirFases({{ (int) session('fases_proyecto') }}));
@elseif($errors->any())
    document.addEventListener('DOMContentLoaded', () => {
        abrirModalCrear();
        (@json(array_values(old('responsables', [])))).forEach(r => agregarResponsable(r));
    });
@endif
</script>

<x-modal-registro-aprendiz :proyectos="$proyectos" route="{{ route('superadmin.proyectos.aprendices.store') }}" />

</x-superadmin-layout>
