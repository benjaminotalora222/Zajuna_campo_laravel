<?php

namespace Tests\Feature\Superadmin;

use App\Models\Proveedor;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProveedorTelefonoSecundarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_proveedor_guarda_el_segundo_telefono_opcional(): void
    {
        $this->prepararSuperadmin();

        $response = $this->post(route('superadmin.proveedores.store'), $this->datosProveedor([
            'telefono_secundario' => '3150001234',
        ]));

        $response->assertRedirect(route('superadmin.proveedores.index'));
        $this->assertDatabaseHas('proveedor', [
            'correo' => 'proveedor@example.com',
            'telefono_secundario' => '3150001234',
        ]);
    }

    public function test_segundo_telefono_rechaza_caracteres_que_no_sean_numeros(): void
    {
        $this->prepararSuperadmin();

        $this->from(route('superadmin.proveedores.index'))
            ->post(route('superadmin.proveedores.store'), $this->datosProveedor([
                'telefono_secundario' => '315ABC1234',
            ]))
            ->assertSessionHasErrors('telefono_secundario');

        $this->assertDatabaseMissing('proveedor', ['correo' => 'proveedor@example.com']);
    }

    public function test_ambos_telefonos_rechazan_mas_de_diez_numeros(): void
    {
        $this->prepararSuperadmin();

        $this->from(route('superadmin.proveedores.index'))
            ->post(route('superadmin.proveedores.store'), $this->datosProveedor([
                'telefono' => '30012345678',
                'telefono_secundario' => '31500012345',
            ]))
            ->assertSessionHasErrors(['telefono', 'telefono_secundario']);

        $this->assertDatabaseMissing('proveedor', ['correo' => 'proveedor@example.com']);
    }

    private function prepararSuperadmin(): void
    {
        Role::create(['nombre' => 'Superadmin']);
        Role::create(['nombre' => 'Operativo']);
        Role::create(['nombre' => 'Proveedor']);
        $this->actingAs(User::factory()->create(['role_id' => 1]));
    }

    private function datosProveedor(array $overrides = []): array
    {
        return array_merge([
            'nombre' => 'Proveedor de prueba',
            'correo' => 'proveedor@example.com',
            'telefono' => '300 000 0000',
            'tipo' => 'Local',
            'estado' => '1',
            'user_name' => 'Contacto de prueba',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ], $overrides);
    }
}
