<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CategoriaController extends Controller
{
    private function soloSuperadmin()
    {
        if (auth()->user()->role_id !== 1) abort(403);
    }

    public function show(Categoria $categoria, Request $request)
    {
        $this->soloSuperadmin();

        $query = Producto::where('categoria_id', $categoria->id);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        if ($stock = $request->input('stock')) {
            if ($stock === 'agotado') {
                $query->where('stockActual', '<=', 0);
            } elseif ($stock === 'bajo') {
                $query->whereRaw('stockActual <= stockMinimo')->whereNotNull('stockMinimo')->where('stockActual', '>', 0);
            }
        }

        $productos = $query->paginate(10)->withQueryString();

        $stats = [
            'total'   => Producto::where('categoria_id', $categoria->id)->count(),
            'activos' => Producto::where('categoria_id', $categoria->id)->where('activo', true)->count(),
            'bajo'    => Producto::where('categoria_id', $categoria->id)->whereRaw('stockActual <= stockMinimo')->whereNotNull('stockMinimo')->where('stockActual', '>', 0)->count(),
            'agotado' => Producto::where('categoria_id', $categoria->id)->where('stockActual', '<=', 0)->count(),
        ];

        return view('superadmin.categorias.show', compact('categoria', 'productos', 'stats'));
    }

    public function index(Request $request)    {
        $this->soloSuperadmin();

        $query = Categoria::latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%");
            });
        }

        if ($request->input('estado') !== null && $request->input('estado') !== '') {
            $query->where('activo', (bool) $request->input('estado'));
        }

        $categorias = $query->get();
        $total      = Categoria::count();

        // Contar productos por categoría en una sola query
        $productosCount = Producto::selectRaw('categoria_id, COUNT(*) as total')
            ->whereNotNull('categoria_id')
            ->groupBy('categoria_id')
            ->pluck('total', 'categoria_id');

        return view('superadmin.categorias.index', compact('categorias', 'total', 'productosCount'));
    }

    public function store(Request $request)
    {
        $this->soloSuperadmin();

        $messages = [
            'nombre.required' => 'El nombre de la categoría es obligatorio.',
            'nombre.min'      => 'El nombre debe tener al menos 3 caracteres.',
            'nombre.regex'    => 'El nombre de la categoría no puede comenzar con números y solo debe contener letras.',
            'nombre.unique'   => 'Ya existe una categoría con este nombre.',
            'descripcion.max' => 'La descripción no puede superar los 500 caracteres.',
            'imagen.image'    => 'El archivo debe ser una imagen válida (JPG, PNG, WEBP).',
            'imagen.mimes'    => 'La imagen debe ser de tipo JPG, PNG o WEBP.',
            'imagen.max'      => 'La imagen no debe superar los 2MB.',
        ];

        $data = $request->validate([
            'nombre'      => ['required', 'string', 'min:3', 'max:100', 'regex:/^\p{L}[\p{L}\s\-]*$/u', 'unique:categoria,nombre'],
            'descripcion' => 'nullable|string|max:500',
            'icono'       => 'nullable|string|max:10',
            'imagen'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'activo'      => 'boolean',
        ], $messages);

        $data['activo'] = $request->boolean('activo', true);
        $data['icono']  = $data['icono'] ?? '📦';

        if ($request->hasFile('imagen')) {
            $data['imagen'] = $request->file('imagen')->store('categorias', 'public');
        }

        $categoria = Categoria::create($data);

        Producto::whereNull('categoria_id')
            ->whereRaw('LOWER(TRIM(categoria)) = ?', [mb_strtolower(trim($categoria->nombre))])
            ->update(['categoria_id' => $categoria->id]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'categoria' => $categoria,
                'message' => 'Categoría creada correctamente.'
            ], 201);
        }

        return redirect()->route('superadmin.categorias.index')
                         ->with('success', 'Categoría creada correctamente.');
    }

    public function update(Request $request, Categoria $categoria)
    {
        $this->soloSuperadmin();

        $messages = [
            'nombre.required' => 'El nombre de la categoría es obligatorio.',
            'nombre.min'      => 'El nombre debe tener al menos 3 caracteres.',
            'nombre.regex'    => 'El nombre de la categoría no puede comenzar con números y solo debe contener letras.',
            'nombre.unique'   => 'Ya existe una categoría con este nombre.',
            'descripcion.max' => 'La descripción no puede superar los 500 caracteres.',
            'imagen.image'    => 'El archivo debe ser una imagen válida (JPG, PNG, WEBP).',
            'imagen.mimes'    => 'La imagen debe ser de tipo JPG, PNG o WEBP.',
            'imagen.max'      => 'La imagen no debe superar los 2MB.',
        ];

        $data = $request->validate([
            'nombre'      => ['required', 'string', 'min:3', 'max:100', 'regex:/^\p{L}[\p{L}\s\-]*$/u', Rule::unique('categoria', 'nombre')->ignore($categoria->id)],
            'descripcion' => 'nullable|string|max:500',
            'icono'       => 'nullable|string|max:10',
            'imagen'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'activo'      => 'boolean',
        ], $messages);

        $data['activo'] = $request->boolean('activo');
        $data['icono']  = $data['icono'] ?? '📦';

        if ($request->boolean('eliminar_imagen')) {
            if ($categoria->imagen) {
                Storage::disk('public')->delete($categoria->imagen);
            }
            $data['imagen'] = null;
        } elseif ($request->hasFile('imagen')) {
            if ($categoria->imagen) {
                Storage::disk('public')->delete($categoria->imagen);
            }
            $data['imagen'] = $request->file('imagen')->store('categorias', 'public');
        }

        $categoria->update($data);

        Producto::where('categoria_id', $categoria->id)->update(['categoria' => $categoria->nombre]);

        return redirect()->route('superadmin.categorias.index')
                         ->with('success', 'Categoría actualizada correctamente.');
    }

    public function destroy(Categoria $categoria)
    {
        $this->soloSuperadmin();

        // No se elimina una categoría que todavía tiene productos
        $productos = Producto::where('categoria_id', $categoria->id)
            ->orWhere(fn ($q) => $q->whereNull('categoria_id')->where('categoria', $categoria->nombre))
            ->count();
        if ($productos > 0) {
            $texto = $productos === 1 ? '1 producto asociado' : "{$productos} productos asociados";
            return redirect()->route('superadmin.categorias.index')->with('error',
                "No se puede eliminar la categoría \"{$categoria->nombre}\" porque tiene {$texto}. "
                . 'Cambia esos productos a otra categoría o desactiva la categoría.');
        }

        if ($categoria->imagen) {
            Storage::disk('public')->delete($categoria->imagen);
        }
        $categoria->delete();
        \App\Models\LogAuditoria::registrar('Categorías', 'Eliminación', "Se eliminó la categoría: {$categoria->nombre}");

        return redirect()->route('superadmin.categorias.index')
                         ->with('success', 'Categoría eliminada.');
    }

    public function toggleActivo(Categoria $categoria)
    {
        $this->soloSuperadmin();
        $categoria->update(['activo' => !$categoria->activo]);
        return back()->with('success', 'Estado de categoría actualizado.');
    }
}
