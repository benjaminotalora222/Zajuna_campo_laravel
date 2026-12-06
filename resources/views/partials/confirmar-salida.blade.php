{{--
    Confirmación antes de cerrar sesión (HU USR-005).
    Intercepta cualquier formulario que apunte a la ruta de logout y pregunta antes de salir.
    Se incluye una sola vez en cada layout, antes de </body>.
--}}
@once
<div id="modalConfirmarSalida" style="display:none; position:fixed; inset:0; z-index:9999; align-items:center; justify-content:center; padding:1rem; background:rgba(17,24,39,.55);"
     role="dialog" aria-modal="true" aria-labelledby="tituloConfirmarSalida">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6 text-center">
        <div class="mx-auto w-14 h-14 rounded-full flex items-center justify-center mb-4" style="background:#fef2f2;">
            <svg class="w-7 h-7" style="color:#dc2626;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>
            </svg>
        </div>
        <h3 id="tituloConfirmarSalida" class="text-lg font-extrabold" style="color:#1c2b16;">¿Cerrar sesión?</h3>
        <p class="text-sm mt-1.5" style="color:#5a5a4f;">Tendrás que volver a ingresar tu correo y contraseña para entrar al sistema.</p>
        <div class="flex gap-3 mt-6">
            <button type="button" id="btnCancelarSalida"
                    class="flex-1 px-4 py-2.5 rounded-xl text-sm font-bold border hover:bg-gray-50" style="border-color:#e7e0cc; color:#1c2b16;">
                Cancelar
            </button>
            <button type="button" id="btnConfirmarSalida"
                    class="flex-1 px-4 py-2.5 rounded-xl text-sm font-bold text-white hover:opacity-90" style="background:#dc2626;">
                Sí, cerrar sesión
            </button>
        </div>
    </div>
</div>
<script>
    (function () {
        var modal = document.getElementById('modalConfirmarSalida');
        var formPendiente = null;

        function abrir(form) {
            formPendiente = form;
            modal.style.display = 'flex';
            document.getElementById('btnCancelarSalida').focus();
        }
        function cerrar() {
            formPendiente = null;
            modal.style.display = 'none';
        }
        function esFormSalida(form) {
            return form && form.tagName === 'FORM' && /\/logout\/?$/.test(new URL(form.action, location.href).pathname);
        }

        // Botón de envío normal
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!esFormSalida(form) || form.dataset.salidaConfirmada === '1') return;
            e.preventDefault();
            abrir(form);
        }, true);

        // Enlaces que envían el formulario con form.submit() (no disparan el evento submit)
        document.addEventListener('click', function (e) {
            var link = e.target.closest('a[href]');
            if (!link) return;
            var form = link.closest('form');
            if (!esFormSalida(form)) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            abrir(form);
        }, true);

        document.getElementById('btnCancelarSalida').addEventListener('click', cerrar);
        document.getElementById('btnConfirmarSalida').addEventListener('click', function () {
            if (!formPendiente) return;
            formPendiente.dataset.salidaConfirmada = '1';
            this.disabled = true;
            this.textContent = 'Cerrando...';
            HTMLFormElement.prototype.submit.call(formPendiente);
        });
        modal.addEventListener('click', function (e) { if (e.target === modal) cerrar(); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.style.display !== 'none') cerrar();
        });
    })();
</script>
@endonce
