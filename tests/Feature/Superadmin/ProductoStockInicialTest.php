<?php

namespace Tests\Feature\Superadmin;

use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Role;
use App\Models\User;
use App\Models\Categoria;
use App\Models\Lote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ProductoStockInicialTest extends TestCase
{
    use RefreshDatabase;

    public function test_producto_puede_crearse_sin_stock_inicial(): void
    {
        Role::create(['nombre' => 'Superadmin']);
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $proveedor = Proveedor::create(['nombre' => 'Proveedor de prueba']);
        $categoria = Categoria::create(['nombre' => 'Granos', 'activo' => true]);

        $response = $this->post(route('superadmin.productos.store'), $this->datosProducto($proveedor, $categoria, 0));

        $response->assertRedirect(route('superadmin.productos.index'));
        $producto = Producto::where('nombre', 'Producto de prueba')->firstOrFail();

        $this->assertSame(0, $producto->stock_calculado);
        $this->assertSame($categoria->id, $producto->categoria_id);
        $this->assertSame('Granos', $producto->categoria);
        $this->assertDatabaseCount('lotes', 0);
        $this->assertDatabaseCount('movimientoinventario', 0);
    }

    public function test_producto_crea_lote_y_movimiento_con_stock_inicial(): void
    {
        Role::create(['nombre' => 'Superadmin']);
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $proveedor = Proveedor::create(['nombre' => 'Proveedor de prueba']);
        $categoria = Categoria::create(['nombre' => 'Granos', 'activo' => true]);

        $response = $this->post(route('superadmin.productos.store'), $this->datosProducto($proveedor, $categoria, 12));

        $response->assertRedirect(route('superadmin.productos.index'));
        $producto = Producto::where('nombre', 'Producto de prueba')->firstOrFail();

        $this->assertSame(12, $producto->stock_calculado);
        $this->assertSame($categoria->id, $producto->categoria_id);
        $this->assertDatabaseHas('lotes', [
            'producto_id' => $producto->id,
            'cantidad_inicial' => 12,
            'cantidad_disponible' => 12,
            'notas' => 'Stock inicial',
        ]);
        $this->assertDatabaseHas('movimientoinventario', [
            'producto_id' => $producto->id,
            'tipo' => 'entrada',
            'cantidad' => 12,
            'motivo' => 'Stock inicial',
        ]);

        $this->get(route('superadmin.categorias.index'))
            ->assertViewHas('productosCount', fn ($counts) => $counts[$categoria->id] === 1);
        $this->get(route('superadmin.categorias.show', $categoria))
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['total'] === 1);
    }

    public function test_producto_no_puede_guardar_una_categoria_que_no_existe(): void
    {
        Role::create(['nombre' => 'Superadmin']);
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $proveedor = Proveedor::create(['nombre' => 'Proveedor de prueba']);
        $datos = $this->datosProducto($proveedor, Categoria::create(['nombre' => 'Granos']), 0);
        $datos['categoria_id'] = 9999;
        $datos['categoria'] = 'Otra categoría';

        $this->from(route('superadmin.productos.index'))
            ->post(route('superadmin.productos.store'), $datos)
            ->assertSessionHasErrors('categoria_id');

        $this->assertDatabaseCount('producto', 0);
    }

    public function test_crear_categoria_asocia_productos_heredados_con_el_mismo_nombre(): void
    {
        Role::create(['nombre' => 'Superadmin']);
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $producto = Producto::create([
            'nombre' => 'Producto heredado',
            'categoria' => '  Granos  ',
        ]);

        $response = $this->postJson(route('superadmin.categorias.store'), [
            'nombre' => 'Granos',
            'activo' => true,
        ]);

        $response->assertCreated()->assertJsonPath('categoria.nombre', 'Granos');
        $categoriaId = $response->json('categoria.id');

        $this->assertDatabaseHas('producto', [
            'id' => $producto->id,
            'categoria_id' => $categoriaId,
        ]);
        $this->assertSame(1, Categoria::findOrFail($categoriaId)->totalProductos());
    }

    public function test_editar_producto_agrega_cantidad_sin_reemplazar_stock_existente(): void
    {
        Role::create(['nombre' => 'Superadmin']);
        $usuario = User::factory()->create(['role_id' => 1]);
        $this->actingAs($usuario);
        $proveedor = Proveedor::create(['nombre' => 'Proveedor de prueba']);
        $categoria = Categoria::create(['nombre' => 'Granos', 'activo' => true]);
        $datos = $this->datosProducto($proveedor, $categoria, 0);
        unset($datos['cantidad_inicial']);
        $producto = Producto::create($datos);
        Lote::create([
            'producto_id' => $producto->id,
            'cantidad_inicial' => 8,
            'cantidad_disponible' => 8,
            'fecha_entrada' => now()->toDateString(),
            'notas' => 'Stock existente',
        ]);

        $datos['cantidad_ingresar'] = 0;
        $this->put(route('superadmin.productos.update', $producto), $datos)
            ->assertRedirect(route('superadmin.productos.index'));
        $this->assertSame(8, $producto->fresh()->stock_calculado);
        $this->assertDatabaseCount('lotes', 1);

        $datos['cantidad_ingresar'] = 5;
        $this->put(route('superadmin.productos.update', $producto), $datos)
            ->assertRedirect(route('superadmin.productos.index'));

        $this->assertSame(13, $producto->fresh()->stock_calculado);
        $this->assertDatabaseCount('lotes', 2);
        $this->assertDatabaseHas('lotes', [
            'producto_id' => $producto->id,
            'cantidad_inicial' => 5,
            'cantidad_disponible' => 5,
            'notas' => 'Entrada desde edición de producto',
        ]);
        $this->assertDatabaseHas('movimientoinventario', [
            'producto_id' => $producto->id,
            'user_id' => $usuario->id,
            'tipo' => 'entrada',
            'cantidad' => 5,
            'motivo' => 'Entrada desde edición de producto',
        ]);
    }

    public function test_comando_inactiva_productos_solo_si_todo_el_stock_disponible_esta_vencido(): void
    {
        $productoVencido = Producto::create([
            'nombre' => 'Producto vencido',
            'activo' => true,
        ]);
        Lote::create([
            'producto_id' => $productoVencido->id,
            'cantidad_inicial' => 4,
            'cantidad_disponible' => 4,
            'fecha_entrada' => now()->subDays(10)->toDateString(),
            'fecha_vencimiento' => now()->subDay()->toDateString(),
        ]);

        $productoVigente = Producto::create([
            'nombre' => 'Producto con lote vigente',
            'activo' => true,
        ]);
        Lote::create([
            'producto_id' => $productoVigente->id,
            'cantidad_inicial' => 4,
            'cantidad_disponible' => 4,
            'fecha_entrada' => now()->subDays(10)->toDateString(),
            'fecha_vencimiento' => now()->subDay()->toDateString(),
        ]);
        Lote::create([
            'producto_id' => $productoVigente->id,
            'cantidad_inicial' => 3,
            'cantidad_disponible' => 3,
            'fecha_entrada' => now()->toDateString(),
            'fecha_vencimiento' => now()->addDays(10)->toDateString(),
        ]);

        Artisan::call('zajuna:desactivar-productos-vencidos');

        $this->assertFalse($productoVencido->fresh()->activo);
        $this->assertTrue($productoVigente->fresh()->activo);
    }

    private function datosProducto(Proveedor $proveedor, Categoria $categoria, int $cantidad): array
    {
        return [
            'nombre' => 'Producto de prueba',
            'precio' => 1000,
            'unidad' => 'unidad',
            'categoria' => $categoria->nombre,
            'categoria_id' => $categoria->id,
            'proveedor_id' => $proveedor->id,
            'cantidad_inicial' => $cantidad,
            'activo' => '1',
        ];
    }
}
