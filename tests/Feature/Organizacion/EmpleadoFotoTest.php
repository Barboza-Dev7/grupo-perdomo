<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Organizacion\Models\Empleado;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->datos = [
        'tipo_documento' => 'CC',
        'numero_documento' => '001234',
        'nombres' => 'Ana',
        'apellidos' => 'Gómez',
        'activo' => '1',
    ];
    $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
});

test('un empleado admite una foto cuadrada que se conserva o reemplaza al editar', function (): void {
    $storage = Storage::fake('local');
    $index = route('organizacion.empleados.index');

    $this->actingAs($this->admin)->get(route('organizacion.empleados.create'))
        ->assertOk()->assertSee('enctype="multipart/form-data"', false)->assertSee('Foto del empleado');
    $this->post(route('organizacion.empleados.store'), [
        ...$this->datos,
        'foto' => UploadedFile::fake()->image('perfil.png', 200, 200),
    ])->assertRedirect($index)->assertSessionHasNoErrors();

    $empleado = Empleado::sole();
    $fotoAnterior = $empleado->foto;
    $storage->assertExists($fotoAnterior);
    $this->get($index)->assertOk()->assertSee($empleado->fotoUrl());
    $this->get(route('organizacion.empleados.edit', $empleado))
        ->assertOk()->assertSee($empleado->fotoUrl())->assertSee('Reemplazar foto');

    $this->patch(route('organizacion.empleados.update', $empleado), $this->datos)->assertRedirect($index);
    expect($empleado->refresh()->foto)->toBe($fotoAnterior);

    $this->patch(route('organizacion.empleados.update', $empleado), [
        ...$this->datos,
        'foto' => UploadedFile::fake()->image('perfil-nuevo.jpg', 240, 240),
    ])->assertRedirect($index)->assertSessionHasNoErrors();

    expect($empleado->refresh()->foto)->not->toBe($fotoAnterior);
    $storage->assertMissing($fotoAnterior);
    expect($storage->allFiles('organizacion/empleados'))->toBe([$empleado->foto]);
});

test('se rechaza una foto rectangular, incluso si la diferencia es de un píxel', function (): void {
    $storage = Storage::fake('local');

    $this->actingAs($this->admin)->post(route('organizacion.empleados.store'), [
        ...$this->datos,
        'foto' => UploadedFile::fake()->image('rectangular.png', 201, 200),
    ])->assertSessionHasErrors('foto');

    $this->assertDatabaseCount('empleados', 0);
    expect($storage->allFiles())->toBe([]);
});

test('la foto se sirve a usuarios autenticados desde el registro del empleado', function (): void {
    Storage::fake('local');
    $foto = UploadedFile::fake()->image('perfil.png', 200, 200)->store('organizacion/empleados', 'local');
    $empleado = Empleado::create([...$this->datos, 'foto' => $foto]);
    $sinFoto = Empleado::create([...$this->datos, 'numero_documento' => '001235']);

    $this->get(route('organizacion.empleados.foto', $empleado))->assertRedirect(route('login'));
    $this->actingAs(lectorOrganizacion('empleados.view'))->get(route('organizacion.empleados.foto', $empleado))
        ->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('organizacion.empleados.foto', $sinFoto))->assertNotFound();
});
