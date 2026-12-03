<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Lote;
use App\Models\LogAuditoria;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductoController extends Controller
{
    private function soloSuperadmin()
    {
        if (auth()->user()->role_id !== 1) abort(403);
    }

    public function index(Request $request)
    {
        $this->soloSuperadmin();

        $query = Producto::with(['lotes', 'categoriaRelacion'])->orderBy('updated_at', 'desc')->orderBy('id', 'desc');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre',      'like', "%{$search}%")
                  ->orWhere('codigoBarras','like', "%{$search}%")
                  ->orWhere('categoria', 'like', "%{$search}%")
                  ->orWhereHas('categoriaRelacion', fn($c) => $c->where('nombre', 'like', "%{$search}%"));
            });
        }

        if ($cat = $request->input('categoria')) {
            if (is_numeric($cat)) {
                $categoriaObj = Categoria::find((int) $cat);
                if ($categoriaObj) {
                    $query->where(function ($q) use ($categoriaObj) {
                        $q->where('categoria_id', $categoriaObj->id)
                          ->orWhereRaw('LOWER(TRIM(categoria)) = ?', [mb_strtolower(trim($categoriaObj->nombre))]);
                    });
                } else {
                    $query->where('categoria_id', (int) $cat);
                }
            } else {
                $query->where(function ($q) use ($cat) {
                    $q->whereRaw('LOWER(TRIM(categoria)) = ?', [mb_strtolower(trim($cat))])
                      ->orWhereHas('categoriaRelacion', fn($c) => $c->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower(trim($cat))]));
                });
            }
        }

        if ($request->input('stock') === 'bajo') {
            // Stock bajo: productos cuyo stock calculado desde lotes <= stockMinimo
            $query->whereHas('lotes', fn($q) => $q->where('cantidad_disponible', '>', 0))
                  ->whereNotNull('stockMinimo')
                  ->whereRaw('(SELECT COALESCE(SUM(cantidad_disponible),0) FROM lotes WHERE lotes.producto_id = producto.id) <= stockMinimo');
        } elseif ($request->input('stock') === 'agotado') {
            $query->whereDoesntHave('lotes', fn($q) => $q->where('cantidad_disponible', '>', 0));
        }

        if ($request->input('activo') !== null && $request->input('activo') !== '') {
            $query->where('activo', (bool) $request->input('activo'));
        }

        $productos    = $query->paginate(10)->withQueryString();

        // Solo las categorías registradas en el módulo de Categorías
        $categoriasModulo = Categoria::orderBy('nombre')->get(['id', 'nombre', 'activo']);
        $categorias       = $categoriasModulo->pluck('nombre');

        $proveedores = Proveedor::orderBy('nombre')->get(['id', 'nombre', 'codigo']);

        $stats = [
            'total'   => Producto::count(),
            'activos' => Producto::where('activo', true)->count(),
            'bajo'    => Producto::whereNotNull('stockMinimo')
                            ->whereRaw('(SELECT COALESCE(SUM(cantidad_disponible),0) FROM lotes WHERE lotes.producto_id = producto.id) <= stockMinimo')
                            ->whereRaw('(SELECT COALESCE(SUM(cantidad_disponible),0) FROM lotes WHERE lotes.producto_id = producto.id) > 0')
                            ->count(),
            'agotado' => Producto::whereDoesntHave('lotes', fn($q) => $q->where('cantidad_disponible', '>', 0))->count(),
        ];

        return view('superadmin.productos.index', compact('productos', 'categorias', 'categoriasModulo', 'stats', 'proveedores'));
    }

    public function store(Request $request)
    {
        $this->soloSuperadmin();

        $messages = [
            'nombre.required'           => 'El nombre del producto es obligatorio.',
            'nombre.min'                => 'El nombre debe tener al menos 3 caracteres.',
            'nombre.regex'              => 'El nombre del producto no puede comenzar con números y solo debe contener letras.',
            'descripcion.max'           => 'La descripción no puede superar los 1000 caracteres.',
            'precio.required'           => 'El precio es obligatorio.',
            'precio.numeric'            => 'El precio debe ser un número válido.',
            'precio.min'                => 'El precio no puede ser negativo.',
            'precio.max'                => 'El precio no puede exceder $99.999.999,99.',
            'stockMinimo.integer'       => 'El stock mínimo debe ser un número entero (sin letras ni decimales).',
            'stockMinimo.min'           => 'El stock mínimo no puede ser negativo.',
            'stockMinimo.max'           => 'El stock mínimo no puede superar 9.999.999.',
            'cantidad_inicial.integer'  => 'La cantidad inicial debe ser un número entero.',
            'cantidad_inicial.min'      => 'La cantidad inicial no puede ser negativa.',
            'cantidad_inicial.max'      => 'La cantidad inicial no puede superar 9.999.999.',
            'categoria_id.required'     => 'Debes seleccionar una categoría registrada.',
            'categoria_id.exists'       => 'La categoría seleccionada ya no está disponible.',
            'codigoBarras.regex'        => 'El código de barras solo debe contener números.',
            'codigoBarras.max'          => 'El código de barras no puede exceder 50 dígitos.',
            'diasPerecederoMax.integer' => 'Los días perecederos deben ser un número entero (sin letras ni decimales).',
            'diasPerecederoMax.min'     => 'Los días perecederos no pueden ser negativos.',
            'diasPerecederoMax.max'     => 'Los días perecederos máximos no pueden superar 3.650 días (10 años).',
            'unidad.required'           => 'La unidad de medida es obligatoria.',
            'unidad.in'                 => 'La unidad de medida seleccionada no es válida.',
            'proveedor_id.required'     => 'Debes seleccionar un proveedor.',
            'proveedor_id.exists'       => 'El proveedor seleccionado no es válido.',
            'imagen.image'              => 'El archivo debe ser una imagen válida (JPG, PNG, WEBP).',
            'imagen.mimes'              => 'La imagen debe ser de tipo JPG, PNG o WEBP.',
            'imagen.max'                => 'La imagen no debe superar los 2MB.',
        ];

        $data = $request->validate([
            'nombre'            => ['required', 'string', 'min:3', 'max:255', 'regex:/^\p{L}[\p{L}\s\-\.\'\(\)]*$/u'],
            'descripcion'       => ['nullable', 'string', 'max:1000'],
            'precio'            => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'iva'               => ['nullable', 'numeric', 'min:0', 'max:100'],
            'unidad'            => ['required', 'string', 'max:50', 'in:kg,g,lb,litro,saco,caja,unidad,bulto,canasta'],
            'stockMinimo'       => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'cantidad_inicial' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'categoria_id'      => ['required', 'integer', 'exists:categoria,id'],
            'codigoBarras'      => ['nullable', 'string', 'max:50', 'regex:/^[0-9]+$/'],
            'diasPerecederoMax' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'imagen'            => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'proveedor_id'      => ['required', 'exists:proveedor,id'],
        ], $messages);

        if ($request->hasFile('imagen')) {
            $data['imagen'] = $request->file('imagen')->store('productos', 'public');
        }

        $data['activo'] = $request->input('activo') == '1' || $request->input('activo') === true;
        $data['categoria'] = Categoria::findOrFail($data['categoria_id'])->nombre;
        $cantidadInicial = (int) ($data['cantidad_inicial'] ?? 0);
        unset($data['cantidad_inicial']);

        DB::transaction(function () use ($data, $cantidadInicial) {
            $producto = Producto::create($data);

            if ($cantidadInicial > 0) {
                $lote = Lote::create([
                    'producto_id'         => $producto->id,
                    'cantidad_inicial'    => $cantidadInicial,
                    'cantidad_disponible' => $cantidadInicial,
                    'fecha_entrada'       => now()->toDateString(),
                    'notas'               => 'Stock inicial',
                ]);

                MovimientoInventario::create([
                    'producto_id'     => $producto->id,
                    'lote_id'         => $lote->id,
                    'user_id'         => auth()->id(),
                    'tipo'            => 'entrada',
                    'cantidad'        => $cantidadInicial,
                    'motivo'          => 'Stock inicial',
                    'fechaMovimiento' => now(),
                ]);
            }
        });

        LogAuditoria::registrar('Productos', 'Creación', "Se creó el producto: {$data['nombre']}");

        return redirect()->route('superadmin.productos.index')
                         ->with('success', 'Producto creado correctamente.');
    }

    public function update(Request $request, Producto $producto)
    {
        $this->soloSuperadmin();

        $messages = [
            'nombre.required'           => 'El nombre del producto es obligatorio.',
            'nombre.min'                => 'El nombre debe tener al menos 3 caracteres.',
            'nombre.regex'              => 'El nombre del producto no puede comenzar con números y solo debe contener letras.',
            'descripcion.max'           => 'La descripción no puede superar los 1000 caracteres.',
            'precio.required'           => 'El precio es obligatorio.',
            'precio.numeric'            => 'El precio debe ser un número válido.',
            'precio.min'                => 'El precio no puede ser negativo.',
            'precio.max'                => 'El precio no puede exceder $99.999.999,99.',
            'stockMinimo.integer'       => 'El stock mínimo debe ser un número entero (sin letras ni decimales).',
            'stockMinimo.min'           => 'El stock mínimo no puede ser negativo.',
            'stockMinimo.max'           => 'El stock mínimo no puede superar 9.999.999.',
            'cantidad_ingresar.integer' => 'La cantidad a ingresar debe ser un número entero.',
            'cantidad_ingresar.min'     => 'La cantidad a ingresar no puede ser negativa.',
            'cantidad_ingresar.max'     => 'La cantidad a ingresar no puede superar 9.999.999.',
            'categoria_id.required'     => 'Debes seleccionar una categoría registrada.',
            'categoria_id.exists'       => 'La categoría seleccionada ya no está disponible.',
            'codigoBarras.regex'        => 'El código de barras solo debe contener números.',
            'codigoBarras.max'          => 'El código de barras no puede exceder 50 dígitos.',
            'diasPerecederoMax.integer' => 'Los días perecederos deben ser un número entero (sin letras ni decimales).',
            'diasPerecederoMax.min'     => 'Los días perecederos no pueden ser negativos.',
            'diasPerecederoMax.max'     => 'Los días perecederos máximos no pueden superar 3.650 días (10 años).',
            'unidad.required'           => 'La unidad de medida es obligatoria.',
            'unidad.in'                 => 'La unidad de medida seleccionada no es válida.',
            'proveedor_id.required'     => 'Debes seleccionar un proveedor.',
            'proveedor_id.exists'       => 'El proveedor seleccionado no es válido.',
            'imagen.image'              => 'El archivo debe ser una imagen válida (JPG, PNG, WEBP).',
            'imagen.mimes'              => 'La imagen debe ser de tipo JPG, PNG o WEBP.',
            'imagen.max'                => 'La imagen no debe superar los 2MB.',
        ];

        $data = $request->validate([
            'nombre'            => ['required', 'string', 'min:3', 'max:255', 'regex:/^\p{L}[\p{L}\s\-\.\'\(\)]*$/u'],
            'descripcion'       => ['nullable', 'string', 'max:1000'],
            'precio'            => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'iva'               => ['nullable', 'numeric', 'min:0', 'max:100'],
            'unidad'            => ['required', 'string', 'max:50', 'in:kg,g,lb,litro,saco,caja,unidad,bulto,canasta'],
            'stockMinimo'       => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'cantidad_ingresar' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'categoria_id'      => ['required', 'integer', 'exists:categoria,id'],
            'codigoBarras'      => ['nullable', 'string', 'max:50', 'regex:/^[0-9]+$/'],
            'diasPerecederoMax' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'imagen'            => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'proveedor_id'      => ['required', 'exists:proveedor,id'],
        ], $messages);

        if ($request->hasFile('imagen')) {
            if ($producto->imagen) Storage::disk('public')->delete($producto->imagen);
            $data['imagen'] = $request->file('imagen')->store('productos', 'public');
        }

        $data['activo'] = $request->input('activo') == '1' || $request->input('activo') === true;
        $data['categoria'] = Categoria::findOrFail($data['categoria_id'])->nombre;
        $cantidadIngresar = (int) ($data['cantidad_ingresar'] ?? 0);
        unset($data['cantidad_ingresar']);

        DB::transaction(function () use ($producto, $data, $cantidadIngresar) {
            $producto->update($data);

            if ($cantidadIngresar > 0) {
                $lote = Lote::create([
                    'producto_id'         => $producto->id,
                    'cantidad_inicial'    => $cantidadIngresar,
                    'cantidad_disponible' => $cantidadIngresar,
                    'fecha_entrada'       => now()->toDateString(),
                    'notas'               => 'Entrada desde edición de producto',
                ]);

                MovimientoInventario::create([
                    'producto_id'     => $producto->id,
                    'lote_id'         => $lote->id,
                    'user_id'         => auth()->id(),
                    'tipo'            => 'entrada',
                    'cantidad'        => $cantidadIngresar,
                    'motivo'          => 'Entrada desde edición de producto',
                    'fechaMovimiento' => now(),
                ]);
            }
        });

        LogAuditoria::registrar('Productos', 'Actualización', "Se actualizó el producto: {$producto->nombre}");

        return redirect()->route('superadmin.productos.index')
                         ->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(Producto $producto)
    {
        $this->soloSuperadmin();
        if ($producto->imagen) Storage::disk('public')->delete($producto->imagen);
        $producto->delete();
        LogAuditoria::registrar('Productos', 'Eliminación', "Se eliminó el producto: {$producto->nombre}");
        return redirect()->route('superadmin.productos.index')
                         ->with('success', 'Producto eliminado correctamente.');
    }
}
