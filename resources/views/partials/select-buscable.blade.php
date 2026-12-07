{{--
    Lista desplegable con búsqueda: cualquier <select data-buscable> se convierte en un campo
    donde se escribe y se van sugiriendo las opciones. El <select> original queda oculto y
    sincronizado (mismo name, mismos eventos "change"), así los formularios no cambian.
    Funciona también con selects creados después (ej. ítems de venta).
--}}
<style>
    .sb-wrap { position: relative; }
    .sb-input { width: 100%; padding-right: 2.25rem !important; }
    .sb-caret { position: absolute; right: .75rem; top: 50%; transform: translateY(-50%); pointer-events: none; color: #9a9a8a; }
    /* Fija a la pantalla (posición calculada en JS) para que ningún contenedor con scroll la recorte */
    .sb-list { position: fixed; z-index: 9999; max-height: 15rem; overflow-y: auto;
               background: #fff; border: 1px solid #e7e0cc; border-radius: .75rem; box-shadow: 0 12px 28px rgba(28,43,22,.14); }
    .sb-opt { padding: .5rem .85rem; font-size: .8125rem; cursor: pointer; color: #1c2b16; }
    .sb-opt:hover, .sb-opt.sb-activa { background: #faf5ff; color: #71277a; }
    .sb-opt.sb-sel { font-weight: 700; }
    .sb-opt mark { background: #fef3c7; color: inherit; border-radius: 2px; padding: 0 1px; }
    .sb-vacio { padding: .75rem .85rem; font-size: .75rem; color: #9a9a8a; text-align: center; }
</style>
<script>
(function () {
    const norm = s => String(s || '').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
    const esc = s => String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function resaltar(texto, q) {
        if (!q) return esc(texto);
        const i = norm(texto).indexOf(norm(q));
        if (i < 0) return esc(texto);
        return esc(texto.slice(0, i)) + '<mark>' + esc(texto.slice(i, i + q.length)) + '</mark>' + esc(texto.slice(i + q.length));
    }

    function mejorar(select) {
        if (select.dataset.sbListo) return;
        select.dataset.sbListo = '1';

        const wrap = document.createElement('div');
        wrap.className = 'sb-wrap';
        const input = document.createElement('input');
        input.type = 'text';
        input.autocomplete = 'off';
        input.className = select.className + ' sb-input';
        input.style.cssText = select.style.cssText;
        input.placeholder = select.dataset.placeholder || (select.options[0] && !select.options[0].value ? select.options[0].text : 'Escribe para buscar...');
        const caret = document.createElement('span');
        caret.className = 'sb-caret';
        caret.innerHTML = '<svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>';
        const lista = document.createElement('div');
        lista.className = 'sb-list';
        lista.hidden = true;

        select.parentNode.insertBefore(wrap, select);
        wrap.append(input, caret);
        document.body.appendChild(lista); // fuera de modales con transform/blur que desplazarían la posición fija
        wrap.appendChild(select);
        select.style.display = 'none';
        select.tabIndex = -1;

        let activa = -1, visibles = [];

        const textoSel = () => {
            const o = select.options[select.selectedIndex];
            return o && o.value !== '' ? o.text.trim() : '';
        };
        const sync = () => { if (document.activeElement !== input) input.value = textoSel(); input.disabled = select.disabled; };

        function pintar(q) {
            visibles = [...select.options].filter(o => o.value !== '' && !o.disabled && (!q || norm(o.text).includes(norm(q))));
            // La opción vacía ("Todos", "Sin proyecto"...) se ofrece primero para poder volver a ella, salvo en campos obligatorios
            const vacia = [...select.options].find(o => o.value === '' && !o.disabled);
            if (vacia && !q && !select.required && vacia.text.trim()) visibles.unshift(vacia);
            activa = visibles.length ? 0 : -1;
            lista.innerHTML = visibles.length
                ? visibles.slice(0, 200).map((o, i) =>
                    `<div class="sb-opt ${o.selected ? 'sb-sel' : ''} ${i === activa ? 'sb-activa' : ''}" data-i="${i}">${resaltar(o.text.trim(), q)}</div>`).join('')
                : '<div class="sb-vacio">Sin coincidencias</div>';
        }
        // Ubica la lista justo debajo del campo (o encima si no cabe abajo)
        function ubicar() {
            if (lista.hidden) return;
            const r = input.getBoundingClientRect();
            const alto = Math.min(lista.scrollHeight, 240);
            const abajo = window.innerHeight - r.bottom - 8;
            const arriba = r.top - 8;
            lista.style.left = r.left + 'px';
            lista.style.width = r.width + 'px';
            if (abajo < alto && arriba > abajo) {
                lista.style.top = Math.max(8, r.top - alto - 4) + 'px';
                lista.style.maxHeight = Math.min(240, arriba) + 'px';
            } else {
                lista.style.top = (r.bottom + 4) + 'px';
                lista.style.maxHeight = Math.max(120, Math.min(240, abajo)) + 'px';
            }
        }
        function mostrar() { lista.hidden = false; ubicar(); }
        function abrir() { pintar(input.value === textoSel() ? '' : input.value); mostrar(); }
        function cerrar() {
            lista.hidden = true;
            if (!document.body.contains(select)) { lista.remove(); return; } // el campo ya no existe
            sync();
        }
        window.addEventListener('scroll', ubicar, true);
        window.addEventListener('resize', ubicar);
        function elegir(o) {
            select.value = o.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            select.dispatchEvent(new Event('input', { bubbles: true }));
            input.value = o.text.trim();
            lista.hidden = true;
        }
        function marcar(i) {
            activa = i;
            lista.querySelectorAll('.sb-opt').forEach((el, j) => el.classList.toggle('sb-activa', j === i));
            lista.querySelector('.sb-activa')?.scrollIntoView({ block: 'nearest' });
        }

        input.addEventListener('focus', () => { input.select(); abrir(); });
        input.addEventListener('input', () => { pintar(input.value); mostrar(); });
        input.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown') { e.preventDefault(); if (lista.hidden) abrir(); else marcar(Math.min(activa + 1, visibles.length - 1)); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); marcar(Math.max(activa - 1, 0)); }
            else if (e.key === 'Enter') { if (!lista.hidden && visibles[activa]) { e.preventDefault(); elegir(visibles[activa]); } }
            else if (e.key === 'Escape') { cerrar(); input.blur(); }
            else if (e.key === 'Tab') { cerrar(); }
        });
        lista.addEventListener('mousedown', e => {
            const el = e.target.closest('.sb-opt');
            if (el) { e.preventDefault(); elegir(visibles[+el.dataset.i]); }
        });
        input.addEventListener('blur', () => setTimeout(cerrar, 120));
        select.addEventListener('change', sync);

        // Si el código cambia el valor del select (select.value = x), reflejarlo en el campo
        const proto = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
        Object.defineProperty(select, 'value', { get() { return proto.get.call(this); }, set(v) { proto.set.call(this, v); sync(); } });
        const protoIdx = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');
        Object.defineProperty(select, 'selectedIndex', { get() { return protoIdx.get.call(this); }, set(v) { protoIdx.set.call(this, v); sync(); } });
        new MutationObserver(sync).observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });

        // Validación nativa: si el select es obligatorio y está vacío, avisar en el campo visible
        select.addEventListener('invalid', e => { e.preventDefault(); input.setCustomValidity('Selecciona una opción de la lista.'); input.reportValidity(); });
        input.addEventListener('input', () => input.setCustomValidity(''));

        sync();
    }

    function mejorarTodos(raiz = document) {
        raiz.querySelectorAll?.('select[data-buscable]').forEach(mejorar);
    }
    window.mejorarSelectsBuscables = mejorarTodos;

    document.addEventListener('DOMContentLoaded', () => {
        mejorarTodos();
        new MutationObserver(muts => muts.forEach(m => m.addedNodes.forEach(n => {
            if (n.nodeType !== 1) return;
            if (n.matches?.('select[data-buscable]')) mejorar(n); else mejorarTodos(n);
        }))).observe(document.body, { childList: true, subtree: true });
    });
})();
</script>
