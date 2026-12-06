{{--
    Dashboard de participación en transferencias y shows (HU ADM-010).
    Recibe:
      $resumen  → App\Models\Actividad::resumenParticipacion(...)
      $filtros  → (opcional) true para mostrar el formulario de filtros
      $accion   → (opcional) URL del formulario de filtros
      $extras   → (opcional) parámetros ocultos para conservar en el formulario (ej. ['pestana' => 'participacion'])
--}}
@php
    $nombresMes = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    $maxAct  = max(1, $resumen['meses']->max('actividades'));
    $maxPart = max(1, $resumen['meses']->max('participantes'));
    $periodoTexto = ($resumen['mes'] ? $nombresMes[$resumen['mes'] - 1] . ' de ' : 'Todo ') . $resumen['anio']
        . ($resumen['tipo'] ? ' · ' . (\App\Models\Actividad::TIPOS[$resumen['tipo']] ?? '') : '');
@endphp

@if($filtros ?? false)
<form method="GET" action="{{ $accion }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5 flex flex-wrap gap-3 items-end">
    @foreach(($extras ?? []) as $k => $v)
        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
    @endforeach
    <div>
        <label class="block text-xs font-semibold mb-1.5" style="color:#5a5a4f;">Año</label>
        <select name="anio" class="px-3 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
            @foreach(range(now()->year + 1, now()->year - 4) as $a)
                <option value="{{ $a }}" @selected($resumen['anio'] == $a)>{{ $a }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold mb-1.5" style="color:#5a5a4f;">Mes</label>
        <select name="mes" class="px-3 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
            <option value="">Todo el año</option>
            @foreach($nombresMes as $i => $nm)
                <option value="{{ $i + 1 }}" @selected($resumen['mes'] == $i + 1)>{{ $nm }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold mb-1.5" style="color:#5a5a4f;">Tipo de actividad</label>
        <select name="tipo_actividad" class="px-3 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
            <option value="">Todos</option>
            @foreach(\App\Models\Actividad::TIPOS as $v => $n)
                <option value="{{ $v }}" @selected($resumen['tipo'] === $v)>{{ $n }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="px-5 py-2.5 rounded-xl font-bold text-sm text-white hover:opacity-90" style="background:#39a900;">Ver</button>
</form>
@endif

@if($resumen['actividades'] === 0)
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 px-6 py-14 text-center">
        <p class="text-sm font-bold" style="color:#1c2b16;">No hay datos disponibles para {{ $periodoTexto }}.</p>
        <p class="text-xs mt-1" style="color:#9a9a8a;">Cuando se registren transferencias, shows u otras actividades en ese periodo aparecerán aquí.</p>
    </div>
@else
    {{-- Tarjetas --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        @foreach([
            ['Actividades', number_format($resumen['actividades']), '#71277a', '#faf5ff'],
            ['Participantes', number_format($resumen['participantes']), '#1d4ed8', '#eff6ff'],
            ['Promedio por actividad', $resumen['promedio'], '#166534', '#f0fdf4'],
            ['No planeadas', number_format($resumen['no_planeadas']), '#92400e', '#fffbeb'],
        ] as [$lbl, $val, $col, $bg])
        <div class="rounded-2xl p-4 border border-gray-100 shadow-sm" style="background:{{ $bg }};">
            <p class="text-[11px] font-bold uppercase tracking-wider" style="color:{{ $col }};">{{ $lbl }}</p>
            <p class="text-2xl font-extrabold mt-1" style="color:#1c2b16;">{{ $val }}</p>
        </div>
        @endforeach
    </div>
    <p class="text-xs mb-4" style="color:#5a5a4f;">Periodo: <b>{{ $periodoTexto }}</b>
        @if($resumen['sin_dato'] > 0)
            · <span style="color:#92400e;">{{ $resumen['sin_dato'] }} actividad(es) sin número de participantes registrado</span>
        @endif
    </p>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Barras mensuales --}}
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
                <h3 class="text-sm font-extrabold" style="color:#1c2b16;">Actividades y participantes por mes · {{ $resumen['anio'] }}</h3>
                <div class="flex items-center gap-3 text-[11px] font-semibold" style="color:#5a5a4f;">
                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded" style="background:#71277a;"></span>Actividades</span>
                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded" style="background:#60a5fa;"></span>Participantes</span>
                </div>
            </div>
            <div class="flex items-end gap-1.5" style="height:190px;">
                @foreach($resumen['meses'] as $m)
                    @php $resaltado = !$resumen['mes'] || $resumen['mes'] === $m['mes']; @endphp
                    <div class="flex-1 flex flex-col items-center justify-end gap-1" style="height:190px; opacity:{{ $resaltado ? '1' : '.35' }};"
                         title="{{ $nombresMes[$m['mes'] - 1] }}: {{ $m['actividades'] }} actividades, {{ $m['participantes'] }} participantes">
                        <div class="flex items-end gap-0.5 w-full justify-center" style="height:160px;">
                            <div class="w-1/2 max-w-[14px] rounded-t" style="height:{{ max(2, round($m['actividades'] / $maxAct * 150)) }}px; background:#71277a;"></div>
                            <div class="w-1/2 max-w-[14px] rounded-t" style="height:{{ max(2, round($m['participantes'] / $maxPart * 150)) }}px; background:#60a5fa;"></div>
                        </div>
                        <span class="text-[10px] font-semibold" style="color:#9a9a8a;">{{ $m['nombre'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Por tipo --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-sm font-extrabold mb-4" style="color:#1c2b16;">Por tipo de actividad</h3>
            @php $maxTipo = max(1, $resumen['por_tipo']->max('participantes')); @endphp
            <div class="space-y-3">
                @foreach($resumen['por_tipo'] as $t)
                <div>
                    <div class="flex justify-between text-xs mb-1">
                        <span class="font-bold" style="color:#1c2b16;">{{ $t['tipo'] }}</span>
                        <span style="color:#5a5a4f;">{{ $t['actividades'] }} act. · {{ number_format($t['participantes']) }} pers.</span>
                    </div>
                    <div class="h-2 rounded-full" style="background:#f3f0e8;">
                        <div class="h-2 rounded-full" style="width:{{ max(3, round($t['participantes'] / $maxTipo * 100)) }}%; background:#39a900;"></div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
