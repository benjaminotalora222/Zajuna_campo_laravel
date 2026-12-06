{{--
    Pestañas dentro de un módulo (mismo diseño que en Movimientos).

    Uso:
        @php $pestanaActiva = in_array(request('pestana'), ['ordenes', 'por_pedir'], true) ? request('pestana') : 'ordenes'; @endphp
        @include('partials.pestanas-modulo', ['pestanas' => [
            'ordenes'   => ['label' => 'Órdenes de pedido', 'icono' => '<path d="..."/>'],
            'por_pedir' => ['label' => 'Productos por pedir', 'contador' => 3],
        ], 'activa' => $pestanaActiva])

        <div data-panel-pestana="ordenes" class="{{ $pestanaActiva === 'ordenes' ? '' : 'hidden' }}"> ... </div>

    Un mismo panel puede repartirse en varios bloques con el mismo data-panel-pestana.
    La pestaña elegida queda en la URL (?pestana=...) y se conserva al recargar.
--}}
<div class="flex flex-wrap gap-1 p-1 rounded-2xl bg-white border border-gray-100 shadow-sm w-fit mb-6" role="tablist" data-barra-pestanas>
    @foreach($pestanas as $clave => $pt)
        @php $esActiva = $clave === $activa; @endphp
        <button type="button" role="tab" data-ir-pestana="{{ $clave }}" aria-selected="{{ $esActiva ? 'true' : 'false' }}"
                class="pestana-btn inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition {{ $esActiva ? 'pestana-activa text-white shadow-sm' : 'text-gray-500 hover:text-gray-800 hover:bg-gray-50' }}">
            @if(!empty($pt['icono']))
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">{!! $pt['icono'] !!}</svg>
            @endif
            {{ $pt['label'] }}
            @if(!empty($pt['contador']))
                <span class="pestana-contador px-1.5 py-0.5 rounded-full text-[11px] font-extrabold">{{ $pt['contador'] }}</span>
            @endif
        </button>
    @endforeach
</div>

@once
<style>
    .pestana-btn.pestana-activa { background:#71277a; }
    .pestana-btn .pestana-contador { background:#fef3c7; color:#92400e; }
    .pestana-btn.pestana-activa .pestana-contador { background:rgba(255,255,255,.25); color:#fff; }
</style>
<script>
    (function () {
        function mostrarPestana(clave, guardarEnUrl) {
            document.querySelectorAll('[data-panel-pestana]').forEach(function (panel) {
                panel.classList.toggle('hidden', panel.dataset.panelPestana !== clave);
            });
            document.querySelectorAll('[data-ir-pestana]').forEach(function (btn) {
                var activa = btn.dataset.irPestana === clave;
                btn.classList.toggle('pestana-activa', activa);
                btn.classList.toggle('text-white', activa);
                btn.classList.toggle('shadow-sm', activa);
                btn.classList.toggle('text-gray-500', !activa);
                btn.classList.toggle('hover:text-gray-800', !activa);
                btn.classList.toggle('hover:bg-gray-50', !activa);
                btn.setAttribute('aria-selected', activa ? 'true' : 'false');
            });
            if (guardarEnUrl) {
                var url = new URL(window.location.href);
                url.searchParams.set('pestana', clave);
                history.replaceState(null, '', url);
            }
        }
        window.mostrarPestana = function (clave) { mostrarPestana(clave, true); };
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-ir-pestana]');
            if (btn) mostrarPestana(btn.dataset.irPestana, true);
        });
    })();
</script>
@endonce
