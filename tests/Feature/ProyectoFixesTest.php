<?php

namespace Tests\Feature;

use App\Mail\RecuperarContrasenaMail;
use App\Models\Insumo;
use App\Models\Mesa;
use App\Models\Permission;
use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProyectoFixesTest extends TestCase
{
    use RefreshDatabase;

    private Role $adminRole;
    private Role $baristaRole;
    private User $admin;
    private User $barista;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::create(['nombre' => 'administrador']);
        $this->baristaRole = Role::create(['nombre' => 'barista']);

        $permisos = [
            'ver producto', 'crear producto', 'editar producto', 'actualizar producto', 'eliminar producto',
            'ver insumo', 'crear insumo', 'editar insumo', 'actualizar insumo', 'eliminar insumo',
            'ver pedido', 'crear pedido', 'editar pedido', 'actualizar pedido', 'eliminar pedido',
            'ver mesa', 'crear mesa', 'actualizar mesa', 'eliminar mesa',
            'ver roles', 'editar rol', 'actualizar rol', 'eliminar rol',
        ];

        $ids = [];
        foreach ($permisos as $nombre) {
            $ids[] = Permission::create(['nombre' => $nombre])->id;
        }
        $this->adminRole->permissions()->sync($ids);

        $this->admin = User::create([
            'name' => 'Fabián Mendoza',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('12345678'),
            'role_id' => $this->adminRole->id,
        ]);

        $this->barista = User::create([
            'name' => 'Barista Uno',
            'email' => 'barista@gmail.com',
            'password' => Hash::make('12345678'),
            'role_id' => $this->baristaRole->id,
        ]);
    }

    public function test_1_y_2_administrador_nunca_se_elimina_pero_otros_usuarios_si(): void
    {
        $this->actingAs($this->admin)
            ->delete("/dashboard/usuarios/{$this->admin->id}")
            ->assertSessionHasErrors('error');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);

        $this->actingAs($this->admin)
            ->delete("/dashboard/usuarios/{$this->barista->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('users', ['id' => $this->barista->id]);
    }

    public function test_3_producto_nunca_se_elimina_y_queda_sin_stock(): void
    {
        $producto = Producto::create([
            'nombre' => 'Cappuccino',
            'stock' => 10,
            'precio_nano' => 1500,
            'precio_mini' => 2000,
            'precio_normal' => 2500,
            'precio_max' => 3000,
        ]);

        $this->actingAs($this->admin)
            ->delete("/dashboard/productos/{$producto->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'stock' => 0,
        ]);
    }

    public function test_4_insumo_nunca_se_elimina_y_queda_sin_stock(): void
    {
        $insumo = Insumo::create([
            'nombre' => 'Leche Entera',
            'stock' => 20,
            'unidad' => 'unidad',
        ]);

        $this->actingAs($this->admin)
            ->delete("/dashboard/insumos/{$insumo->id}")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('insumos', [
            'id' => $insumo->id,
            'stock' => 0,
        ]);
    }

    public function test_5_usuarios_no_acepta_segundo_administrador_ni_numeros_en_nombre(): void
    {
        $this->actingAs($this->admin)
            ->post('/dashboard/usuarios', [
                'name' => 'Otro Admin',
                'email' => 'admin2@gmail.com',
                'role_id' => $this->adminRole->id,
                'password' => '12345678',
                'password_confirmation' => '12345678',
            ])
            ->assertSessionHasErrors('role_id');

        $this->actingAs($this->admin)
            ->post('/dashboard/usuarios', [
                'name' => 'Juan123',
                'email' => 'juan@gmail.com',
                'role_id' => $this->baristaRole->id,
                'password' => '12345678',
                'password_confirmation' => '12345678',
            ])
            ->assertSessionHasErrors('name');

        $this->actingAs($this->admin)
            ->post('/dashboard/usuarios', [
                'name' => 'Juan Pérez',
                'email' => 'juan@gmail.com',
                'role_id' => $this->baristaRole->id,
                'password' => '12345678',
                'password_confirmation' => '12345678',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'juan@gmail.com']);
    }

    public function test_6_pedidos_no_acepta_numeros_en_nombre_cliente(): void
    {
        $producto = Producto::create([
            'nombre' => 'Espresso',
            'stock' => 10,
            'precio_nano' => 1500,
            'precio_mini' => 2000,
            'precio_normal' => 2500,
            'precio_max' => 3000,
        ]);

        $this->actingAs($this->admin)
            ->post('/dashboard/pedidos', [
                'nombre_cliente' => 'Carlos123',
                'estado' => 'pendiente',
                'tipo_pedido' => 'presencial',
                'producto_id' => $producto->id,
                'tamano' => 'normal',
            ])
            ->assertSessionHasErrors('nombre_cliente');

        $this->actingAs($this->admin)
            ->post('/dashboard/pedidos', [
                'nombre_cliente' => 'Carlos López',
                'estado' => 'pendiente',
                'tipo_pedido' => 'presencial',
                'producto_id' => $producto->id,
                'tamano' => 'normal',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_7_mesas_no_acepta_negativos_ni_cero(): void
    {
        $this->actingAs($this->admin)
            ->post('/dashboard/mesas', ['numero' => -1])
            ->assertSessionHasErrors('numero');

        $this->actingAs($this->admin)
            ->post('/dashboard/mesas', ['numero' => 0])
            ->assertSessionHasErrors('numero');

        $this->actingAs($this->admin)
            ->post('/dashboard/mesas', ['numero' => 5])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mesas', ['numero' => 5]);
    }

    public function test_8_pedidos_qr_no_acepta_numeros_ni_vacios(): void
    {
        $mesa = Mesa::create([
            'numero' => 1,
            'estado' => 'libre',
            'qr_token' => 'token123456',
        ]);

        $producto = Producto::create([
            'nombre' => 'Latte',
            'stock' => 10,
            'precio_nano' => 1500,
            'precio_mini' => 2000,
            'precio_normal' => 2500,
            'precio_max' => 3000,
        ]);

        Insumo::create([
            'nombre' => 'Vaso Normal 360ml',
            'stock' => 10,
            'unidad' => 'unidad',
        ]);

        $this->post('/pedidos', [
            'mesa_id' => $mesa->id,
            'nombre_cliente' => '',
            'producto_id' => $producto->id,
            'tamano' => 'normal',
        ])->assertSessionHasErrors('nombre_cliente');

        $this->post('/pedidos', [
            'mesa_id' => $mesa->id,
            'nombre_cliente' => '   ',
            'producto_id' => $producto->id,
            'tamano' => 'normal',
        ])->assertSessionHasErrors('nombre_cliente');

        $this->post('/pedidos', [
            'mesa_id' => $mesa->id,
            'nombre_cliente' => 'Maria2026',
            'producto_id' => $producto->id,
            'tamano' => 'normal',
        ])->assertSessionHasErrors('nombre_cliente');

        $this->post('/pedidos', [
            'mesa_id' => $mesa->id,
            'nombre_cliente' => 'María José',
            'producto_id' => $producto->id,
            'tamano' => 'normal',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pedidos', ['nombre_cliente' => 'María José']);
    }

    public function test_9_inventario_no_acepta_numeros_al_crear(): void
    {
        $this->actingAs($this->admin)
            ->post('/dashboard/productos', [
                'nombre' => 'Cafe 123',
                'precio_nano' => 1000,
                'precio_mini' => 1500,
                'precio_normal' => 2000,
                'precio_max' => 2500,
                'stock' => 5,
            ])
            ->assertSessionHasErrors('nombre');

        $this->actingAs($this->admin)
            ->post('/dashboard/insumos', [
                'nombre' => 'Azucar 500',
                'stock' => 10,
            ])
            ->assertSessionHasErrors('nombre');

        $this->actingAs($this->admin)
            ->post('/dashboard/insumos', [
                'nombre' => 'Azúcar Rubia',
                'stock' => 10,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_10_recuperar_contrasena_admin_y_cada_barista_por_su_propio_correo(): void
    {
        Mail::fake();

        $clienteRole = Role::create(['nombre' => 'cliente']);
        User::create([
            'name' => 'Cliente Prueba',
            'email' => 'cliente@gmail.com',
            'password' => Hash::make('12345678'),
            'role_id' => $clienteRole->id,
        ]);

        $baristaDos = User::create([
            'name' => 'Barista Dos',
            'email' => 'barista2@gmail.com',
            'password' => Hash::make('12345678'),
            'role_id' => $this->baristaRole->id,
        ]);

        $this->post('/forgot-password', [
            'email' => 'cliente@gmail.com',
            'canal' => 'correo',
        ])->assertSessionHasErrors('email');

        $this->post('/forgot-password', [
            'email' => 'admin@gmail.com',
            'canal' => 'correo',
        ])->assertSessionHasNoErrors();

        $codigoAdmin = null;

        Mail::assertSent(RecuperarContrasenaMail::class, function (RecuperarContrasenaMail $mail) use (&$codigoAdmin) {
            if ($mail->hasTo('admin@gmail.com')) {
                $codigoAdmin = $mail->codigo;

                return strlen($mail->codigo) === 6;
            }

            return false;
        });

        $this->assertNotNull($codigoAdmin);

        $this->post('/reset-password', [
            'email' => 'admin@gmail.com',
            'codigo' => '000000',
            'password' => 'nuevaClave123',
            'password_confirmation' => 'nuevaClave123',
        ])->assertSessionHasErrors('codigo');

        $this->post('/reset-password', [
            'email' => 'admin@gmail.com',
            'codigo' => $codigoAdmin,
            'password' => 'nuevaClave123',
            'password_confirmation' => 'nuevaClave123',
        ])->assertRedirect('/');

        $this->admin->refresh();
        $this->assertTrue(Hash::check('nuevaClave123', $this->admin->password));

        $this->post('/forgot-password', [
            'email' => 'barista@gmail.com',
            'canal' => 'correo',
        ])->assertSessionHasNoErrors();

        $this->post('/forgot-password', [
            'email' => 'barista2@gmail.com',
            'canal' => 'correo',
        ])->assertSessionHasNoErrors();

        $codigoBaristaUno = null;
        $codigoBaristaDos = null;

        Mail::assertSent(RecuperarContrasenaMail::class, function (RecuperarContrasenaMail $mail) use (&$codigoBaristaUno) {
            if ($mail->hasTo('barista@gmail.com')) {
                $codigoBaristaUno = $mail->codigo;

                return strlen($mail->codigo) === 6;
            }

            return false;
        });

        Mail::assertSent(RecuperarContrasenaMail::class, function (RecuperarContrasenaMail $mail) use (&$codigoBaristaDos) {
            if ($mail->hasTo('barista2@gmail.com')) {
                $codigoBaristaDos = $mail->codigo;

                return strlen($mail->codigo) === 6;
            }

            return false;
        });

        $this->assertNotNull($codigoBaristaUno);
        $this->assertNotNull($codigoBaristaDos);

        $this->post('/reset-password', [
            'email' => 'barista2@gmail.com',
            'codigo' => $codigoBaristaDos,
            'password' => 'claveBaristaDos99',
            'password_confirmation' => 'claveBaristaDos99',
        ])->assertRedirect('/');

        $baristaDos->refresh();
        $this->barista->refresh();
        $this->assertTrue(Hash::check('claveBaristaDos99', $baristaDos->password));
        $this->assertTrue(Hash::check('12345678', $this->barista->password));

        $this->post('/reset-password', [
            'email' => 'barista@gmail.com',
            'codigo' => $codigoBaristaUno,
            'password' => 'claveBarista99',
            'password_confirmation' => 'claveBarista99',
        ])->assertRedirect('/');

        $this->barista->refresh();
        $this->assertTrue(Hash::check('claveBarista99', $this->barista->password));
    }

    public function test_10b_recuperar_contrasena_por_whatsapp_admin_y_barista(): void
    {
        config([
            'services.whatsapp.webhook_url' => 'https://example.test/whatsapp-hook',
        ]);

        $codigoCapturado = null;

        Http::fake(function ($request) use (&$codigoCapturado) {
            $codigoCapturado = $request['codigo'] ?? null;

            return Http::response(['ok' => true], 200);
        });

        $this->post('/forgot-password', [
            'canal' => 'whatsapp',
            'email' => 'barista@gmail.com',
            'telefono' => '',
        ])->assertSessionHasErrors('telefono');

        $this->post('/forgot-password', [
            'canal' => 'whatsapp',
            'email' => 'barista@gmail.com',
            'telefono' => '+56912345678',
        ])->assertSessionHasNoErrors();

        $this->assertNotNull($codigoCapturado);
        $this->assertSame(6, strlen($codigoCapturado));

        $this->post('/reset-password', [
            'email' => 'barista@gmail.com',
            'telefono' => '+56912345678',
            'codigo' => $codigoCapturado,
            'password' => 'claveWhatsAppBarista',
            'password_confirmation' => 'claveWhatsAppBarista',
        ])->assertRedirect('/');

        $this->barista->refresh();
        $this->assertTrue(Hash::check('claveWhatsAppBarista', $this->barista->password));
    }

    public function test_11_barista_puede_cambiar_nombre_correo_y_contrasena_en_su_panel(): void
    {
        $this->actingAs($this->barista)
            ->get('/dashboard/perfil')
            ->assertOk();

        $this->actingAs($this->barista)
            ->post('/dashboard/perfil/nombre', [
                'name' => 'Barista123',
                'email' => 'carlos.barista@gmail.com',
            ])
            ->assertSessionHasErrors('name');

        $this->actingAs($this->barista)
            ->post('/dashboard/perfil/nombre', [
                'name' => 'Carlos Barista',
                'email' => 'carlos.barista@gmail.com',
            ])
            ->assertSessionHasNoErrors();

        $this->barista->refresh();
        $this->assertSame('Carlos Barista', $this->barista->name);
        $this->assertSame('carlos.barista@gmail.com', $this->barista->email);

        $this->actingAs($this->barista)
            ->post('/dashboard/perfil/password', [
                'current_password' => 'incorrecta',
                'password' => 'nuevaClaveBarista',
                'password_confirmation' => 'nuevaClaveBarista',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($this->barista)
            ->post('/dashboard/perfil/password', [
                'current_password' => '12345678',
                'password' => 'nuevaClaveBarista',
                'password_confirmation' => 'nuevaClaveBarista',
            ])
            ->assertSessionHasNoErrors();

        $this->barista->refresh();
        $this->assertTrue(Hash::check('nuevaClaveBarista', $this->barista->password));
    }
}
