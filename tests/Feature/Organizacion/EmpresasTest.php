<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Organizacion\Models\Empresa;
use Spatie\Permission\Models\Role;

test('un administrador registra y edita empresas desde el panel', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $datos = [
        'razon_social' => 'Taller de prueba S.A.S.',
        'nombre_comercial' => 'Taller de prueba',
        'nit' => '012.345.678-9',
        'activa' => '1',
    ];

    $this->actingAs($admin)
        ->get(route('organizacion.empresas.create'))
        ->assertOk()
        ->assertSee('Nueva empresa');

    $this->post(route('organizacion.empresas.store'), $datos)
        ->assertRedirect(route('organizacion.empresas.index'))
        ->assertSessionHas('empresa_status');

    $empresa = Empresa::sole();
    expect($empresa->nit)->toBe('0123456789')->and($empresa->activa)->toBeTrue();

    $this->get(route('organizacion.empresas.edit', $empresa))
        ->assertOk()
        ->assertSee($empresa->razon_social);

    $this->patch(route('organizacion.empresas.update', $empresa), [
        ...$datos,
        'razon_social' => 'Razón social actualizada',
        'activa' => '0',
    ])->assertRedirect(route('organizacion.empresas.index'));

    $this->assertDatabaseHas('empresas', [
        'id' => $empresa->id,
        'razon_social' => 'Razón social actualizada',
        'nit' => '0123456789',
        'activa' => false,
    ]);

    $this->get(route('organizacion.empresas.index', ['buscar' => '012.345.678-9', 'estado' => 'inactiva']), [
        'HX-Request' => 'true',
    ])->assertOk()
        ->assertHeader('X-Panel-Fragment', 'true')
        ->assertSee('Razón social actualizada')
        ->assertDontSee('class="panel-shell"', false);
});

test('el NIT es único aun si se escribe con un formato diferente', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $otraEmpresa = Empresa::create(['razon_social' => 'Empresa A', 'nit' => '1000000001', 'activa' => true]);
    $empresa = Empresa::create(['razon_social' => 'Empresa B', 'nit' => '1000000002', 'activa' => true]);
    $datos = ['razon_social' => 'Empresa duplicada', 'nit' => '100.000.000-1', 'activa' => '1'];

    $this->actingAs($admin)
        ->from(route('organizacion.empresas.create'))
        ->post(route('organizacion.empresas.store'), $datos)
        ->assertRedirect(route('organizacion.empresas.create'))
        ->assertSessionHasErrors('nit');

    $this->from(route('organizacion.empresas.edit', $empresa))
        ->patch(route('organizacion.empresas.update', $empresa), $datos)
        ->assertRedirect(route('organizacion.empresas.edit', $empresa))
        ->assertSessionHasErrors('nit');

    expect($otraEmpresa->fresh()->razon_social)->toBe('Empresa A')
        ->and($empresa->fresh()->nit)->toBe('1000000002');
    $this->assertDatabaseCount('empresas', 2);
});

test('un usuario sin rol admin puede consultar pero no modificar empresas', function (): void {
    $empresa = Empresa::create(['razon_social' => 'Empresa existente', 'nit' => '1000000001', 'activa' => true]);
    $datos = ['razon_social' => 'Intento de cambio', 'nit' => '1000000002', 'activa' => '1'];

    $this->actingAs(User::factory()->create())
        ->get(route('organizacion.empresas.index'))
        ->assertOk()
        ->assertSee('Empresa existente')
        ->assertDontSee('Nueva empresa');

    $this->get(route('organizacion.empresas.create'))->assertForbidden();
    $this->get(route('organizacion.empresas.edit', $empresa))->assertForbidden();
    $this->post(route('organizacion.empresas.store'), $datos)->assertForbidden();
    $this->patch(route('organizacion.empresas.update', $empresa), $datos)->assertForbidden();
    $this->assertDatabaseCount('empresas', 1);
    expect($empresa->fresh()->razon_social)->toBe('Empresa existente');
});

test('una empresa puede guardar y reemplazar su logotipo', function (): void {
    $storage = Storage::fake('local');
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $datos = ['razon_social' => 'Taller de prueba', 'nit' => '1000000009', 'activa' => '1'];

    $this->actingAs($admin)->post(route('organizacion.empresas.store'), [
        ...$datos, 'logo' => UploadedFile::fake()->image('empresa.png'),
    ])->assertRedirect(route('organizacion.empresas.index'));

    $empresa = Empresa::sole();
    $initialLogo = $empresa->logo;
    $storage->assertExists($initialLogo);

    $this->get(route('organizacion.empresas.logo', $empresa))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    $this->patch(route('organizacion.empresas.update', $empresa), [
        ...$datos, 'logo' => UploadedFile::fake()->image('reemplazo.png'),
    ])->assertRedirect(route('organizacion.empresas.index'));

    $storage->assertExists($empresa->fresh()->logo);
    $storage->assertMissing($initialLogo);
});
