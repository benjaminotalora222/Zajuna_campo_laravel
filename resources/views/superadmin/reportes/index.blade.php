@php
$title = 'Reportes';
$catColors = ['#fdc300','#71277a','#39a900','#ef4444','#3b82f6','#f97316','#8b5cf6','#06b6d4'];
$maxVentas = $ventasMensuales->max('total') ?: 1;
$nombresMesArr = [1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',
                  7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'];
@endphp

<x-superadmin-layout :title="$title">
<div class="px-8 py-8 max-w-screen-xl mx-auto" style="color:#1c2b16;">

    {{-- ENCABEZADO --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold leading-tight">Reportes</h1>
            <p class="text-sm mt-1" style="color:#5a5a4f;">Análisis detallado del desempeño comercial y operativo.</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('superadmin.ventas.dashboard') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-sm text-white shadow-sm transition hover:opacity-90"
               style="background:#71277a;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="9" rx="1.5"/>
                    <rect x="14" y="3" width="7" height="5" rx="1.5"/>
                    <rect x="14" y="12" width="7" height="9" rx="1.5"/>
                    <rect x="3" y="16" width="7" height="5" rx="1.5"/>
                </svg>
                <span>Dashboard de Ventas por Proveedor</span>
            </a>
            {{-- Selector mes/año --}}
            <form method="GET" action="{{ route('superadmin.reportes.index') }}" class="flex items-center gap-2">
                <div class="flex items-center gap-2 px-4 py-2.5 rounded-xl border bg-white text-sm"
                     style="border-color:#e7e0cc;">
                    <svg class="w-4 h-4 shrink-0" style="color:#71277a;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="17" rx="2"/><path d="M3 9h18M8 2v4M16 2v4"/>
                    </svg>
                    <select name="mes" onchange="this.form.submit()" class="outline-none bg-transparent text-sm font-semibold" style="color:#1c2b16;">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ $mes == $m ? 'selected' : '' }}>{{ $nombresMesArr[$m] }}</option>
                        @endfor
                    </select>
                    <select name="anio" onchange="this.form.submit()" class="outline-none bg-transparent text-sm font-semibold" style="color:#1c2b16;">
                        @for($y = now()->year; $y >= now()->year - 3; $y--)
                            <option value="{{ $y }}" {{ $anio == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
            </form>
        </div>
    </div>


    @if(session('error'))
    <div class="flex items-center gap-3 px-4 py-3 rounded-xl mb-6 text-sm font-semibold"
         style="background:#fef2f2; border:1px solid #fca5a5; color:#991b1b;">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
        {{ session('error') }}
    </div>
    @endif
    {{-- KPIs --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-4 mb-6">
        {{-- Ventas Totales --}}
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0" style="background:#fffbeb;">
                <svg class="w-6 h-6" style="color:#d97706;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
                    <path d="M9 12h3M12 9v3"/>
                </svg>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider mb-0.5" style="color:#9a9a8a;">Ventas Totales</p>
                <p class="text-xl font-extrabold" style="color:#1c2b16;">${{ number_format($ventasTotales, 0, ',', '.') }}</p>
                <p class="text-xs font-semibold mt-0.5" style="color:{{ $varVentas >= 0 ? '#39a900' : '#ef4444' }};">
                    {{ $varVentas >= 0 ? '↑' : '↓' }} {{ abs($varVentas) }}% vs. mes anterior
                </p>
            </div>
        </div>

        {{-- Órdenes de Venta --}}
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0" style="background:#faf5ff;">
                <svg class="w-6 h-6" style="color:#71277a;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M4 4h2l2.4 12.4a2 2 0 0 0 2 1.6h7.4a2 2 0 0 0 2-1.6L21 8H6"/>
                    <circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>
                </svg>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider mb-0.5" style="color:#9a9a8a;">Órdenes de Venta</p>
                <p class="text-xl font-extrabold" style="color:#1c2b16;">{{ $ordenesVenta }}</p>
                <p class="text-xs font-semibold mt-0.5" style="color:{{ $varOrdenes >= 0 ? '#39a900' : '#ef4444' }};">
                    {{ $varOrdenes >= 0 ? '↑' : '↓' }} {{ abs($varOrdenes) }}% vs. mes anterior
                </p>
            </div>
        </div>

        {{-- Clientes Atendidos --}}
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0" style="background:#f0fdf4;">
                <svg class="w-6 h-6" style="color:#39a900;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M3 17v-2a4 4 0 0 1 4-4h3a4 4 0 0 1 4 4v2"/>
                    <circle cx="8.5" cy="7" r="3"/>
                    <path d="M16 3.5a3 3 0 0 1 0 6"/><path d="M17.5 17v-1.5a3.5 3.5 0 0 0-2-3.2"/>
                </svg>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider mb-0.5" style="color:#9a9a8a;">Clientes Atendidos</p>
                <p class="text-xl font-extrabold" style="color:#1c2b16;">{{ $clientesAtendidos }}</p>
                <p class="text-xs font-semibold mt-0.5" style="color:{{ $varClientes >= 0 ? '#39a900' : '#ef4444' }};">
                    {{ $varClientes >= 0 ? '↑' : '↓' }} {{ abs($varClientes) }}% vs. mes anterior
                </p>
            </div>
        </div>

        {{-- Stock bajo --}}
        @php $stockBajo = \App\Models\Producto::whereRaw('stockActual <= stockMinimo')->whereNotNull('stockMinimo')->count(); @endphp
        <div class="rounded-2xl p-5 shadow-sm border flex items-center gap-4"
             style="background:#fffbeb; border-color:#fde68a;">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0" style="background:#fef3c7;">
                <svg class="w-6 h-6" style="color:#d97706;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                    <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider mb-0.5" style="color:#92400e;">Alertas Críticas</p>
                <p class="text-xl font-extrabold" style="color:#92400e;">{{ $stockBajo }}</p>
                <a href="{{ route('superadmin.productos.index', ['stock' => 'bajo']) }}"
                   class="text-xs font-semibold hover:underline" style="color:#d97706;">Ver alertas →</a>
            </div>
        </div>
    </div>

    {{-- PESTAÑAS DEL MÓDULO --}}
    @php $pestanaActiva = in_array(request('pestana'), ['graficas', 'generar'], true) ? request('pestana') : 'graficas'; @endphp
    @include('partials.pestanas-modulo', ['pestanas' => [
        'graficas' => ['label' => 'Gráficas', 'icono' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>'],
        'generar'  => ['label' => 'Generar reportes (PDF / Excel)', 'icono' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 13h6M9 17h6"/>'],
    ], 'activa' => $pestanaActiva])

    {{-- ══ PESTAÑA: GRÁFICAS (fila 1) ══ --}}
    <div data-panel-pestana="graficas" class="{{ $pestanaActiva === 'graficas' ? '' : 'hidden' }}">
    {{-- GRÁFICAS FILA 1 --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">

        {{-- Ventas Mensuales --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-sm font-extrabold" style="color:#1c2b16;">Ventas Mensuales</h3>
                <span class="text-xs px-3 py-1 rounded-full font-bold" style="background:#f3e8ff; color:#71277a;">Últimos 6 meses</span>
            </div>
            <div class="flex items-end gap-2" style="height:160px;">
                @foreach($ventasMensuales as $vm)
                @php
                    $pct    = round(($vm['total'] / $maxVentas) * 100);
                    $height = max(4, $pct * 1.4);
                    $isMax  = $vm['total'] == $ventasMensuales->max('total');
                @endphp
                <div class="flex-1 flex flex-col items-center gap-1" style="height:160px; justify-content:flex-end;">
                    @if($isMax && $vm['total'] > 0)
                    <div class="text-[10px] font-bold px-1.5 py-0.5 rounded text-white mb-0.5"
                         style="background:#71277a; white-space:nowrap;">
                        ${{ number_format($vm['total'], 0, ',', '.') }}
                    </div>
                    @endif
                    <div class="w-full rounded-t-lg transition-all cursor-pointer hover:opacity-80"
                         style="height:{{ $height }}px; background:{{ $isMax ? '#fdc300' : '#e9d5ff' }};">
                    </div>
                    <span class="text-[10px] font-semibold" style="color:#9a9a8a;">{{ $vm['mes'] }}</span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Tendencia de Ventas (línea) --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-sm font-extrabold" style="color:#1c2b16;">Tendencia de Ventas</h3>
                <span class="text-xs px-3 py-1 rounded-full font-bold" style="background:#f0fdf4; color:#166534;">6 meses</span>
            </div>
            @php
                $maxT = $ventasMensuales->max('total') ?: 1;
                $puntos = $ventasMensuales->map(fn($v) => round(($v['total'] / $maxT) * 120))->values();
                $svgWidth  = 100;
                $svgHeight = 120;
                $n = $puntos->count();
                $coords = $puntos->map(fn($v, $i) => [
                    'x' => round(($i / max($n-1, 1)) * $svgWidth),
                    'y' => $svgHeight - $v,
                ])->values();
                $polyline = $coords->map(fn($c) => "{$c['x']},{$c['y']}")->implode(' ');
                $areaPath = "M{$coords[0]['x']},{$svgHeight} " . $coords->map(fn($c) => "L{$c['x']},{$c['y']}")->implode(' ') . " L{$coords->last()['x']},{$svgHeight} Z";
            @endphp
            <div class="relative" style="height:160px;">
                <svg viewBox="0 0 100 120" preserveAspectRatio="none" class="w-full h-full">
                    <defs>
                        <linearGradient id="gradTendencia" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#fdc300" stop-opacity="0.3"/>
                            <stop offset="100%" stop-color="#fdc300" stop-opacity="0.02"/>
                        </linearGradient>
                    </defs>
                    <path d="{{ $areaPath }}" fill="url(#gradTendencia)"/>
                    <polyline points="{{ $polyline }}" fill="none" stroke="#fdc300" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
                    @foreach($coords as $c)
                    <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="2" fill="#fdc300"/>
                    @endforeach
                </svg>
                {{-- Etiquetas meses --}}
                <div class="absolute bottom-0 left-0 right-0 flex justify-between px-1">
                    @foreach($ventasMensuales as $vm)
                    <span class="text-[10px]" style="color:#9a9a8a;">{{ $vm['mes'] }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    </div>

    {{-- ══ PESTAÑA: GENERAR REPORTES ══ --}}
    <div data-panel-pestana="generar" class="{{ $pestanaActiva === 'generar' ? '' : 'hidden' }}">
    {{-- GENERADOR DE REPORTES PDF --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-4">
            <div>
                <h3 class="text-sm font-extrabold" style="color:#1c2b16;">Generar Reporte PDF</h3>
                <p class="text-xs" style="color:#7a7a6e;">Selecciona el módulo y escoge las fechas o días en el calendario para descargar el reporte.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('superadmin.reportes.pdf') }}" target="_blank"
              class="flex flex-wrap gap-3 items-end">

            {{-- Módulo --}}
            <div class="flex-1 min-w-[160px]">
                <label class="block text-xs font-semibold mb-1.5" style="color:#5a5a4f;">Módulo</label>
                <select name="modulo" id="selectModuloPdf" onchange="toggleModuloPdf(this.value)" class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none transition focus:border-[#71277a]"
                        style="border-color:#e7e0cc; background:#fafafa; color:#1c2b16;">
                    <option value="ventas">Ventas (General)</option>
                    <option value="ventas_proveedor">Ventas por Proveedor</option>
                    <option value="transferencias_shows">Transferencias y Shows (Cronograma y Actividades)</option>
                    <option value="mas_vendidos">Productos Más Vendidos (Ranking)</option>
                    <option value="productos">Productos (Catálogo)</option>
                    <option value="ejecucion">Ejecución de Actividades</option>
                    <option value="tareas">Tareas y Avances</option>
                    <option value="proyectos">Proyectos de Investigación</option>
                    <option value="inventario">Inventario</option>
                </select>
            </div>

            {{-- Proveedor (si es módulo ventas_proveedor) --}}
            <div id="divProveedorPdf" class="min-w-[180px]" style="display:none;">
                <label class="block text-xs font-semibold mb-1.5" style="color:#5a5a4f;">Proveedor</label>
                <select data-buscable name="proveedor_id" class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none transition focus:border-[#71277a]"
                        style="border-color:#e7e0cc; background:#fafafa; color:#1c2b16;">
                    <option value="">Todos los proveedores (Consolidado)</option>
                    @if(isset($proveedores))
                        @foreach($proveedores as $prv)
                            <option value="{{ $prv->id }}">{{ $prv->nombre }} ({{ $prv->codigo ?? 'PRV-'.$prv->id }})</option>
                        @endforeach
                    @endif
                </select>
            </div>

            {{-- Período --}}
            <div class="min-w-[170px]">
                <label class="block text-xs font-semibold mb-1.5" style="color:#5a5a4f;">Período / Modo</label>
                <select name="periodo" id="selectPeriodo" onchange="toggleFechas(this.value)"
                        class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none transition focus:border-[#71277a]"
                        style="border-color:#e7e0cc; background:#fafafa; color:#1c2b16;">
                    <option value="rango" selected>Rango de fechas (Calendario)</option>
                    <option value="diario">Día específico (Calendario)</option>
                    <option value="mensual">Mensual</option>
                    <option value="anio_actual">Año actual ({{ now()->year }})</option>
                    <option value="semanal">Semanal (esta semana)</option>
                    <option value="hoy">Hoy</option>
                </select>
            </div>

            {{-- Fecha Desde (Rango) --}}
            <div id="divFechaInicio" class="min-w-[145px]">
                <label class="block text-xs font-semibold mb-1.5" style="color:#5a5a4f;">Desde</label>
                <input type="date" name="fecha_inicio" id="inputFechaInicio"
                       value="{{ $fechaInicio ?? now()->startOfMonth()->toDateString() }}"
                       max="{{ date('Y-m-d') }}"
                       onclick="this.showPicker && this.showPicker()"
                       title="Click para abrir el calendario"
                       class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none cursor-pointer transition focus:border-[#71277a]"
                       style="border-color:#e7e0cc; background:#fafafa; color:#1c2b16;">
            </div>

            {{-- Fecha Hasta (Rango) --}}
            <div id="divFechaFin" class="min-w-[145px]">
                <label class="block text-xs font-semibold mb-1.5" style="color:#5a5a4f;">Hasta</label>
                <input type="date" name="fecha_fin" id="inputFechaFin"
                       value="{{ $fechaFin ?? now()->toDateString() }}"
                       max="{{ date('Y-m-d') }}"
                       onclick="this.showPicker && this.showPicker()"
                       title="Click para abrir el calendario"
                       class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none cursor-pointer transition focus:border-[#71277a]"
                       style="border-color:#e7e0cc; background:#fafafa; color:#1c2b16;">
            </div>

            {{-- Fecha Única (Diario) --}}
            <div id="divFechaDia" class="min-w-[145px]" style="display:none;">
                <label class="block text-xs font-semibold mb-1.5" style="color:#5a5a4f;">Fecha (Día)</label>
                <input type="date" name="fecha" id="inputFechaDia"
                       value="{{ $fecha ?? now()->toDateString() }}"
                       max="{{ date('Y-m-d') }}"
                       onclick="this.showPicker && this.showPicker()"
                       title="Click para abrir el calendario"
                       class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none cursor-pointer transition focus:border-[#71277a]"
                       style="border-color:#e7e0cc; background:#fafafa; color:#1c2b16;">
            </div>

            {{-- Mes/Año (solo mensual) --}}
            <div id="divMes" class="min-w-[130px]" style="display:none;">
                <label class="block text-xs font-semibold mb-1.5" style="color:#5a5a4f;">Mes</label>
                <select name="mes" class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none transition focus:border-[#71277a]"
                        style="border-color:#e7e0cc; background:#fafafa; color:#1c2b16;">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $mes == $m ? 'selected' : '' }}>
                            {{ $nombresMes[$m] ?? $nombresMesArr[$m] }}
                        </option>
                    @endfor
                </select>
            </div>
            <div id="divAnio" class="min-w-[100px]" style="display:none;">
                <label class="block text-xs font-semibold mb-1.5" style="color:#5a5a4f;">Año</label>
                <select name="anio" class="w-full px-3 py-2.5 rounded-xl border text-sm outline-none transition focus:border-[#71277a]"
                        style="border-color:#e7e0cc; background:#fafafa; color:#1c2b16;">
                    @for($y = now()->year; $y >= now()->year - 3; $y--)
                        <option value="{{ $y }}" {{ $anio == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            {{-- Botones Descargar --}}
            <div class="flex items-center gap-2">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm text-white hover:opacity-90 transition shadow-sm cursor-pointer"
                        style="background:#71277a;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    Descargar PDF
                </button>
                <button type="button" onclick="submitReporteExcel(event)"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm text-white hover:opacity-90 transition shadow-sm cursor-pointer"
                        style="background:#39a900;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M8 13h8M8 17h8M8 9h2"/>
                    </svg>
                    Descargar Excel
                </button>
            </div>

            {{-- Accesos rápidos de calendario (Presets) --}}
            <div id="divPresets" class="w-full flex items-center gap-1.5 flex-wrap pt-3 mt-1 border-t text-xs" style="border-color:#f1eee4;">
                <span class="font-semibold mr-1 flex items-center gap-1" style="color:#5a5a4f;">
                    <svg class="w-3.5 h-3.5" style="color:#71277a;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    Atajos de fecha:
                </span>
                <button type="button" onclick="setRangoPreset('hoy')" class="px-2.5 py-1 rounded-lg border text-xs font-semibold hover:bg-gray-50 transition" style="border-color:#e7e0cc; color:#1c2b16; background:#fff;">Hoy</button>
                <button type="button" onclick="setRangoPreset('ayer')" class="px-2.5 py-1 rounded-lg border text-xs font-semibold hover:bg-gray-50 transition" style="border-color:#e7e0cc; color:#1c2b16; background:#fff;">Ayer</button>
                <button type="button" onclick="setRangoPreset(7)" class="px-2.5 py-1 rounded-lg border text-xs font-semibold hover:bg-gray-50 transition" style="border-color:#e7e0cc; color:#1c2b16; background:#fff;">Últimos 7 días</button>
                <button type="button" onclick="setRangoPreset(15)" class="px-2.5 py-1 rounded-lg border text-xs font-semibold hover:bg-gray-50 transition" style="border-color:#e7e0cc; color:#1c2b16; background:#fff;">Últimos 15 días</button>
                <button type="button" onclick="setRangoPreset(30)" class="px-2.5 py-1 rounded-lg border text-xs font-semibold hover:bg-gray-50 transition" style="border-color:#e7e0cc; color:#1c2b16; background:#fff;">Últimos 30 días</button>
                <button type="button" onclick="setRangoPreset('este_mes')" class="px-2.5 py-1 rounded-lg border text-xs font-semibold hover:bg-gray-50 transition" style="border-color:#e7e0cc; color:#1c2b16; background:#fff;">Este mes</button>
                <button type="button" onclick="setRangoPreset('mes_anterior')" class="px-2.5 py-1 rounded-lg border text-xs font-semibold hover:bg-gray-50 transition" style="border-color:#e7e0cc; color:#1c2b16; background:#fff;">Mes anterior</button>
                <button type="button" onclick="setRangoPreset('anio_actual')" class="px-2.5 py-1 rounded-lg border text-xs font-semibold hover:bg-gray-50 transition" style="border-color:#e7e0cc; color:#1c2b16; background:#fff;">Año actual</button>
            </div>
        </form>
    </div>

    </div>

    {{-- ══ PESTAÑA: GRÁFICAS (fila 2) ══ --}}
    <div data-panel-pestana="graficas" class="{{ $pestanaActiva === 'graficas' ? '' : 'hidden' }}">
    {{-- FILA 2 --}}    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Ventas por Categoría --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-sm font-extrabold mb-5" style="color:#1c2b16;">Ventas por Categoría</h3>
            @if($ventasCategoria->count())
            <div class="space-y-3 mb-4">
                @foreach($ventasCategoria as $idx => $vc)
                @php $pct = round(($vc->total / $totalCategoria) * 100); @endphp
                <div>
                    <div class="flex items-center justify-between text-xs mb-1">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background:{{ $catColors[$idx % count($catColors)] }};"></span>
                            <span class="font-semibold" style="color:#1c2b16;">{{ $vc->categoria }}</span>
                        </div>
                        <span class="font-bold" style="color:#9a9a8a;">{{ $pct }}%</span>
                    </div>
                    <div class="w-full h-2 rounded-full overflow-hidden" style="background:#f3f0e8;">
                        <div class="h-full rounded-full" style="width:{{ $pct }}%; background:{{ $catColors[$idx % count($catColors)] }};"></div>
                    </div>
                </div>
                @endforeach
            </div>
            <div class="pt-3 border-t flex items-center justify-between" style="border-color:#f3f0e8;">
                <span class="text-xs" style="color:#9a9a8a;">Total</span>
                <span class="text-sm font-extrabold" style="color:#1c2b16;">${{ number_format($ventasCategoria->sum('total'), 0, ',', '.') }}</span>
            </div>
            @else
            <p class="text-xs text-center py-8" style="color:#9a9a8a;">Sin datos para este período</p>
            @endif
        </div>

        {{-- Productos Más Vendidos --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-extrabold flex items-center gap-1.5" style="color:#1c2b16;">
                            <svg class="w-4 h-4 text-amber-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                            <span>Productos Más Vendidos</span>
                        </h3>
                        <p class="text-xs mt-0.5" style="color:#9a9a8a;">Ranking del período por volumen e ingresos</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider" style="background:#faf5ff; color:#71277a;">
                        Top {{ $topProductos->count() }}
                    </span>
                </div>

                @if($topProductos->count())
                <div class="space-y-2.5">
                    @foreach($topProductos as $idx => $tp)
                    @php
                        $part = round(($tp->total_ventas / $totalTopProductos) * 100, 1);
                        $pctVol = isset($maxUnidadesTop) ? round(($tp->unidades / $maxUnidadesTop) * 100) : $part;
                        $rankStyle = match($idx) {
                            0 => 'background:#fef3c7; color:#b45309; border-color:#fde68a;',
                            1 => 'background:#f1f5f9; color:#475569; border-color:#e2e8f0;',
                            2 => 'background:#ffedd5; color:#c2410c; border-color:#fed7aa;',
                            default => 'background:#fafafa; color:#6b7280; border-color:#e5e7eb;',
                        };
                        $rankText = match($idx) {
                            0 => '🥇',
                            1 => '🥈',
                            2 => '🥉',
                            default => '#' . ($idx + 1),
                        };
                    @endphp
                    <div class="p-2 rounded-xl border transition hover:bg-gray-50/50" style="border-color:#f3f0e8;">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-5 h-5 rounded-md text-[11px] font-black flex items-center justify-center border shrink-0" style="{{ $rankStyle }}">
                                    {{ $rankText }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold truncate" style="color:#1c2b16;" title="{{ $tp->nombre }}">
                                        {{ $tp->nombre }}
                                    </p>
                                    @if(!empty($tp->categoria))
                                    <span class="text-[9px] text-gray-500">
                                        {{ $tp->categoria }}
                                    </span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="text-xs font-extrabold block" style="color:#39a900;">
                                    ${{ number_format($tp->total_ventas, 0, ',', '.') }}
                                </span>
                                <span class="text-[10px] font-semibold" style="color:#5a5a4f;">
                                    {{ $tp->unidades }} {{ $tp->unidades == 1 ? 'ud.' : 'uds.' }} ({{ $part }}%)
                                </span>
                            </div>
                        </div>
                        <div class="w-full h-1.5 rounded-full overflow-hidden" style="background:#f3f0e8;">
                            <div class="h-full rounded-full transition-all duration-500"
                                 style="width:{{ max(6, $pctVol) }}%; background:{{ $idx === 0 ? '#fdc300' : ($idx === 1 ? '#71277a' : '#39a900') }};"></div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="py-8 text-center">
                    <p class="text-xs font-semibold" style="color:#9a9a8a;">Sin ventas en este período</p>
                    <p class="text-[10px] text-gray-400 mt-0.5">Selecciona otro rango en el calendario</p>
                </div>
                @endif
            </div>

            <div class="pt-3 mt-3 border-t flex items-center justify-between" style="border-color:#f3f0e8;">
                <a href="{{ route('superadmin.productos.index') }}"
                   class="text-xs font-bold hover:underline" style="color:#71277a;">
                    Ver catálogo →
                </a>
                <span class="text-xs font-extrabold" style="color:#1c2b16;">
                    Total: ${{ number_format($topProductos->sum('total_ventas'), 0, ',', '.') }}
                </span>
            </div>
        </div>

        {{-- Resumen operativo --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-sm font-extrabold mb-5" style="color:#1c2b16;">Resumen Operativo</h3>
            @php
                $totalProductos   = \App\Models\Producto::count();
                $productosActivos = \App\Models\Producto::where('activo', true)->count();
                $totalProveedores = \App\Models\Proveedor::count();
                $provActivos      = \App\Models\Proveedor::where('estado', true)->count();
                $totalProyectos   = \App\Models\ProyectoInvestigacion::count();
                $proyectosActivos = \App\Models\ProyectoInvestigacion::where('estado', 'en_progreso')->count();
            @endphp
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:#faf5ff;">
                            <svg class="w-4 h-4" style="color:#71277a;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M20 7H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2Z"/>
                                <path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold" style="color:#1c2b16;">Productos</p>
                            <p class="text-[11px]" style="color:#9a9a8a;">{{ $productosActivos }} activos</p>
                        </div>
                    </div>
                    <span class="text-lg font-extrabold" style="color:#71277a;">{{ $totalProductos }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:#f0fdf4;">
                            <svg class="w-4 h-4" style="color:#39a900;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M3 6h18l-2 12H5L3 6Z"/><path d="M8 6V4a4 4 0 0 1 8 0v2"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold" style="color:#1c2b16;">Proveedores</p>
                            <p class="text-[11px]" style="color:#9a9a8a;">{{ $provActivos }} activos</p>
                        </div>
                    </div>
                    <span class="text-lg font-extrabold" style="color:#39a900;">{{ $totalProveedores }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:#fffbeb;">
                            <svg class="w-4 h-4" style="color:#d97706;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M9.5 3h5l1 5-3.5 9h0l-3.5-9 1-5Z"/><path d="M6 21h12"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold" style="color:#1c2b16;">Proyectos</p>
                            <p class="text-[11px]" style="color:#9a9a8a;">{{ $proyectosActivos }} en progreso</p>
                        </div>
                    </div>
                    <span class="text-lg font-extrabold" style="color:#d97706;">{{ $totalProyectos }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:#fef2f2;">
                            <svg class="w-4 h-4" style="color:#ef4444;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="2" y="7" width="20" height="14" rx="2"/>
                                <path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>
                            </svg>
                        </div>
                        <div>
                            <p class="text-xs font-bold" style="color:#1c2b16;">Stock bajo mínimo</p>
                            <p class="text-[11px]" style="color:#9a9a8a;">Requieren reposición</p>
                        </div>
                    </div>
                    <span class="text-lg font-extrabold" style="color:#ef4444;">{{ $stockBajo }}</span>
                </div>
            </div>
            <p class="text-[10px] mt-5 pt-3 border-t" style="border-color:#f3f0e8; color:#d1d5db;">
                Los datos se actualizan automáticamente cada 24 horas.
            </p>
        </div>
    </div>
    </div>

<script>
function toggleModuloPdf(val) {
    const divProv = document.getElementById('divProveedorPdf');
    if (divProv) {
        const isProv = (val === 'ventas_proveedor');
        divProv.style.display = isProv ? '' : 'none';
        const selProv = divProv.querySelector('select');
        if (selProv) selProv.disabled = !isProv;
    }
}

function toggleFechas(val) {
    const divRangoInicio = document.getElementById('divFechaInicio');
    const divRangoFin    = document.getElementById('divFechaFin');
    const divFechaDia    = document.getElementById('divFechaDia');
    const divMes         = document.getElementById('divMes');
    const divAnio        = document.getElementById('divAnio');
    const divPresets     = document.getElementById('divPresets');

    const inpInicio = document.getElementById('inputFechaInicio');
    const inpFin    = document.getElementById('inputFechaFin');
    const inpDia    = document.getElementById('inputFechaDia');
    const selMes    = divMes ? divMes.querySelector('select') : null;
    const selAnio   = divAnio ? divAnio.querySelector('select') : null;

    if (divRangoInicio) divRangoInicio.style.display = (val === 'rango') ? '' : 'none';
    if (divRangoFin)    divRangoFin.style.display    = (val === 'rango') ? '' : 'none';
    if (divFechaDia)    divFechaDia.style.display    = (val === 'diario') ? '' : 'none';
    if (divMes)         divMes.style.display         = (val === 'mensual') ? '' : 'none';
    if (divAnio)        divAnio.style.display        = (val === 'mensual' || val === 'anio_actual') ? '' : 'none';
    if (divPresets)     divPresets.style.display     = (val === 'rango') ? '' : 'none';

    if (inpInicio) inpInicio.disabled = (val !== 'rango');
    if (inpFin)    inpFin.disabled    = (val !== 'rango');
    if (inpDia)    inpDia.disabled    = (val !== 'diario');
    if (selMes)    selMes.disabled    = (val !== 'mensual');
    if (selAnio)   selAnio.disabled   = (val !== 'mensual' && val !== 'anio_actual');
}

function formatFechaLocal(d) {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const dia = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${dia}`;
}

function setRangoPreset(preset) {
    const sel = document.getElementById('selectPeriodo');
    if (sel) {
        sel.value = 'rango';
        toggleFechas('rango');
    }

    const hoy = new Date();
    let inicio = new Date();
    let fin = new Date();

    if (preset === 'hoy') {
        inicio = new Date(hoy);
        fin = new Date(hoy);
    } else if (preset === 'ayer') {
        inicio = new Date(hoy);
        inicio.setDate(hoy.getDate() - 1);
        fin = new Date(inicio);
    } else if (typeof preset === 'number') {
        inicio = new Date(hoy);
        inicio.setDate(hoy.getDate() - (preset - 1));
        fin = new Date(hoy);
    } else if (preset === 'este_mes') {
        inicio = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
        fin = new Date(hoy);
    } else if (preset === 'mes_anterior') {
        inicio = new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1);
        fin = new Date(hoy.getFullYear(), hoy.getMonth(), 0);
    } else if (preset === 'anio_actual') {
        inicio = new Date(hoy.getFullYear(), 0, 1);
        fin = new Date(hoy.getFullYear(), 11, 31);
    }

    const inpInicio = document.getElementById('inputFechaInicio');
    const inpFin    = document.getElementById('inputFechaFin');
    if (inpInicio) inpInicio.value = formatFechaLocal(inicio);
    if (inpFin)    inpFin.value    = formatFechaLocal(fin);
}

function submitReporteExcel(e) {
    if (e) e.preventDefault();
    const form = e.target.closest('form');
    const originalAction = form.action;
    form.action = "{{ route('superadmin.reportes.excel') }}";
    form.submit();
    setTimeout(() => { form.action = originalAction; }, 300);
}

document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('selectPeriodo');
    if (sel) toggleFechas(sel.value);
    const mod = document.getElementById('selectModuloPdf');
    if (mod) toggleModuloPdf(mod.value);
});
</script>

</div>
</x-superadmin-layout>
