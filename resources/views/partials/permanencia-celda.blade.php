{{-- Celda "Tiempo en inventario" (HU OPE-011). Recibe $producto y opcional $clase (padding de la tabla). --}}
@php $perm = $producto->permanencia; @endphp
<td class="{{ $clase ?? 'px-4 py-4' }}">
    @if($perm)
        @php
            [$bg, $color] = match($perm['nivel']) {
                'alto'  => ['#fee2e2', '#991b1b'],
                'medio' => ['#fef3c7', '#92400e'],
                default => ['#f0fdf4', '#166534'],
            };
        @endphp
        <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold whitespace-nowrap" style="background:{{ $bg }}; color:{{ $color }};">
            {{ $perm['texto'] }}
        </span>
        <p class="text-[11px] mt-1 whitespace-nowrap" style="color:#9a9a8a;">Desde el {{ $perm['desde']->locale('es')->isoFormat('D MMM YYYY') }}</p>
    @else
        <span class="text-xs" style="color:#9a9a8a;">Sin existencias</span>
    @endif
</td>
