<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Organizacion\Models\Marca;
use Spatie\Permission\Models\Role;

test('un administrador registra y edita marcas con logotipo', function (): void {
    $storage = Storage::fake('local');
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));

    $this->actingAs($admin)->post(route('organizacion.marcas.store'), [
        'nombre' => '  Marca   de prueba  ',
        'descripcion' => 'Descripción de prueba',
        'activo' => '1',
        'logo' => UploadedFile::fake()->image('inicial.png'),
    ])->assertRedirect(route('organizacion.marcas.index'));

    $marca = Marca::sole();
    $initialLogo = $marca->logo;

    expect($marca->nombre)->toBe('Marca de prueba')->and($marca->activo)->toBeTrue();
    $storage->assertExists($initialLogo);

    $this->get(route('organizacion.marcas.logo', $marca))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->patch(route('organizacion.marcas.update', $marca), [
        'nombre' => 'Marca de prueba',
        'activo' => '0',
    ])->assertRedirect(route('organizacion.marcas.index'));

    expect($marca->fresh()->logo)->toBe($initialLogo);

    $this->patch(route('organizacion.marcas.update', $marca), [
        'nombre' => 'Marca de prueba',
        'activo' => '0',
        'logo' => UploadedFile::fake()->image('nuevo.png'),
    ])->assertRedirect(route('organizacion.marcas.index'));

    $marca->refresh();

    expect($marca->activo)->toBeFalse()->and($marca->logo)->not->toBe($initialLogo);
    $storage->assertExists($marca->logo);
    $storage->assertMissing($initialLogo);

    $this->get(route('organizacion.marcas.index', ['estado' => 'inactiva']), ['HX-Request' => 'true'])
        ->assertOk()
        ->assertHeader('X-Panel-Fragment', 'true')
        ->assertSee('Marca de prueba');
});

test('rechaza nombres de marca duplicados e imágenes no permitidas', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    Marca::create(['nombre' => 'Marca existente', 'activo' => true]);

    $this->actingAs($admin)->from(route('organizacion.marcas.create'))
        ->post(route('organizacion.marcas.store'), [
            'nombre' => 'MARCA EXISTENTE',
            'activo' => '1',
            'logo' => UploadedFile::fake()->create('archivo.svg', 5, 'image/svg+xml'),
        ])
        ->assertRedirect(route('organizacion.marcas.create'))
        ->assertSessionHasErrors(['nombre', 'logo']);

    $this->assertDatabaseCount('marcas', 1);
});

test('un usuario sin rol admin no puede crear ni editar marcas', function (): void {
    $marca = Marca::create(['nombre' => 'Marca existente', 'activo' => true]);
    $data = ['nombre' => 'Otro nombre', 'activo' => '1'];

    $this->actingAs(lectorOrganizacion('marcas.view'))
        ->get(route('organizacion.marcas.index'))
        ->assertOk()
        ->assertDontSee('Nueva marca');

    $this->get(route('organizacion.marcas.create'))->assertForbidden();
    $this->get(route('organizacion.marcas.edit', $marca))->assertForbidden();
    $this->post(route('organizacion.marcas.store'), $data)->assertForbidden();
    $this->patch(route('organizacion.marcas.update', $marca), $data)->assertForbidden();
});
