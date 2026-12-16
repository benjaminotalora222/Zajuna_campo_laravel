<?php

namespace Tests\Feature\Superadmin;

use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductoEliminarUsadoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $rol = Role::forceCreate(['id' => 1, 'nombre' => 'Superadmin']);
        $this->actingAs(User::factory()->create(['role_id' => $rol->id]));
    }

    public function test_producto_sin_uso_se_puede_eliminar(): void
    {
        $producto = Producto::create(['nombre' => 'Producto nuevo']);

        $this->delete(route('superadmin.productos.destroy', $producto))
            ->assertRedirect(route('superadmin.productos.index'))
            ->assertSessionHas('success', 'Producto eliminado correctamente.');

        $this->assertDatabaseMissing('producto', ['id' => $producto->id]);
    }

    public function test_producto_con_venta_no_se_puede_eliminar(): void
    {
        $producto = Producto::create(['nombre' => 'Queso campesino']);
        $ventaId = DB::table('venta')->insertGetId(['fechaVenta' => now(), 'total' => 5000]);
        DB::table('venta_items')->insert(['venta_id' => $ventaId, 'idProducto' => $producto->id, 'cantidad' => 1]);

        $this->delete(route('superadmin.productos.destroy', $producto))
            ->assertRedirect(route('superadmin.productos.index'))
            ->assertSessionHas('error', 'No se puede eliminar el producto "Queso campesino" porque tiene ventas registradas. '
                . 'Para que no se siga usando, edítalo y márcalo como inactivo.');

        $this->assertDatabaseHas('producto', ['id' => $producto->id]);
    }

    public function test_producto_con_movimientos_o_lotes_no_se_puede_eliminar(): void
    {
        $producto = Producto::create(['nombre' => 'Yogur natural']);
        DB::table('movimientoinventario')->insert([
            'producto_id' => $producto->id, 'tipo' => 'entrada', 'cantidad' => 5, 'motivo' => 'Ingreso',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->delete(route('superadmin.productos.destroy', $producto))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'tiene movimientos de inventario'));

        $this->assertDatabaseHas('producto', ['id' => $producto->id]);
    }

    public function test_listado_bloquea_el_boton_eliminar_de_los_productos_usados(): void
    {
        $usado = Producto::create(['nombre' => 'Producto usado']);
        $libre = Producto::create(['nombre' => 'Producto libre']);
        $ventaId = DB::table('venta')->insertGetId(['fechaVenta' => now(), 'total' => 1000]);
        DB::table('venta_items')->insert(['venta_id' => $ventaId, 'idProducto' => $usado->id, 'cantidad' => 1]);

        $this->get(route('superadmin.productos.index'))
            ->assertOk()
            ->assertViewHas('noEliminables', fn ($n) => isset($n[$usado->id]) && ! isset($n[$libre->id]))
            ->assertSee('No se puede eliminar: tiene ventas registradas', false)
            ->assertSee("abrirModalEliminar({$libre->id},", false)
            ->assertDontSee("abrirModalEliminar({$usado->id},", false);
    }

    public function test_producto_dentro_de_una_orden_con_varios_productos_no_se_puede_eliminar(): void
    {
        $principal = Producto::create(['nombre' => 'Queso campesino']);
        $otro = Producto::create(['nombre' => 'Arequipe']);
        DB::table('ordenpedido')->insert([
            'numero_orden' => 'OP-PRUEBA-2', 'producto_id' => $principal->id, 'cantidad_solicitada' => 15,
            'estado' => 'enviada', 'fecha_generacion' => now(), 'created_at' => now(), 'updated_at' => now(),
            'detalles' => json_encode([['producto_id' => $principal->id, 'cantidad' => 10], ['producto_id' => $otro->id, 'cantidad' => 5]]),
        ]);

        $this->delete(route('superadmin.productos.destroy', $otro))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'tiene órdenes de pedido'));

        $this->assertDatabaseHas('producto', ['id' => $otro->id]);
    }
}
