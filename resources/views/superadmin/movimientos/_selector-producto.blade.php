{{-- Selector de producto con buscador (usa el estado Alpine de movimientos()) --}}
<div>
    <label class="block text-sm font-semibold mb-1.5">Producto <span style="color:#ef4444;">*</span></label>
    <input type="hidden" name="producto_id" :value="producto ? producto.id : ''">

    {{-- Producto elegido --}}
    <template x-if="producto">
        <div class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border" style="border-color:#e9d5ff; background:#faf5ff;">
            <div>
                <p class="font-extrabold" x-text="producto.nombre"></p>
                <p class="text-xs mt-0.5 font-semibold flex items-center gap-1" style="color:#71277a;">
                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 9h18l-2 11H5L3 9zM8 9V6a4 4 0 0 1 8 0v3"/></svg>
                    Proveedor: <span x-text="producto.proveedor || 'Sin proveedor'"></span>
                </p>
                <p class="text-xs mt-0.5" style="color:#5a5a4f;">
                    Stock actual: <strong x-text="`${producto.stock} ${producto.unidad || ''}`"></strong>
                    <template x-if="producto.minimo">
                        <span> · mínimo <span x-text="producto.minimo"></span></span>
                    </template>
                </p>
            </div>
            <button type="button" @click="producto = null; cantidad = ''" class="text-xs font-bold px-3 py-1.5 rounded-lg border hover:bg-white" style="border-color:#e9d5ff; color:#71277a;">
                Cambiar
            </button>
        </div>
    </template>

    {{-- Buscador --}}
    <template x-if="!producto">
        <div>
            <div class="relative">
                <input type="text" x-model="busqueda" placeholder="Busca el producto o el proveedor..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border text-sm outline-none" style="border-color:#e7e0cc; background:#fafafa;">
                <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            </div>
            <p class="text-[11px] mt-2 mb-1 font-semibold" style="color:#9a9a8a;">Toca un producto del catálogo para elegirlo:</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 max-h-72 overflow-y-auto p-0.5">
                <template x-for="p in filtrados" :key="p.id">
                    <button type="button" @click="elegir(p)"
                            class="rounded-xl border overflow-hidden text-left transition hover:shadow-md hover:border-purple-300" style="border-color:#f3f0e8;">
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
            <div>
                <p x-show="!filtrados.length" class="px-4 py-4 text-center text-xs" style="color:#9a9a8a;"
                   x-text="modal === 'salida' ? 'No hay productos con stock que coincidan.' : 'No se encontraron productos.'"></p>
            </div>
        </div>
    </template>
</div>
