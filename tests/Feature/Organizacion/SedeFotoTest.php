<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Sede;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $empresa = Empresa::create(['razon_social' => 'Empresa piloto', 'nit' => '1900000001']);
    $this->datos = [
        'empresa_id' => $empresa->id,
        'nombre' => 'Sede piloto',
        'departamento' => 'Magdalena',
        'ciudad' => 'Santa Marta',
        'direccion' => 'Calle 20',
        'activo' => '1',
    ];
    $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
});

test('una sede guarda una sola foto y la reemplaza al subir otra', function (): void {
    $storage = Storage::fake('local');

    $this->actingAs($this->admin)->post(route('organizacion.sedes.store'), [
        ...$this->datos,
        'foto' => UploadedFile::fake()->image('frente.png', 320, 180),
    ])->assertRedirect(route('organizacion.sedes.index'));

    $sede = Sede::sole();
    $primera = $sede->foto;
    $storage->assertExists($primera);

    $this->patch(route('organizacion.sedes.update', $sede), [
        ...$this->datos, 'nombre' => 'Sede actualizada',
    ])->assertRedirect(route('organizacion.sedes.index'));
    expect($sede->fresh()->foto)->toBe($primera);

    $this->patch(route('organizacion.sedes.update', $sede), [
        ...$this->datos,
        'foto' => UploadedFile::fake()->image('taller.png', 1600, 900),
    ])->assertRedirect(route('organizacion.sedes.index'));

    $sede->refresh();
    expect($sede->foto)->not->toBe($primera);
    $storage->assertExists($sede->foto);
    $storage->assertMissing($primera);
    expect($storage->allFiles('organizacion/sedes'))->toBe([$sede->foto]);

    $this->get(route('organizacion.sedes.show', $sede))
        ->assertOk()
        ->assertSee('Foto de la sede')
        ->assertSee(route('organizacion.sedes.foto', $sede));
});

test('se rechazan las fotos que no son 16 por 9 y los envios con varios archivos', function (): void {
    $storage = Storage::fake('local');
    $formulario = route('organizacion.sedes.create');

    $this->actingAs($this->admin)->from($formulario)->post(route('organizacion.sedes.store'), [
        ...$this->datos,
        'foto' => UploadedFile::fake()->image('cuadrada.png', 200, 200),
    ])->assertRedirect($formulario)->assertSessionHasErrors('foto');

    $this->from($formulario)->post(route('organizacion.sedes.store'), [
        ...$this->datos,
        'foto' => [
            UploadedFile::fake()->image('frente.png', 320, 180),
            UploadedFile::fake()->image('taller.png', 320, 180),
        ],
    ])->assertRedirect($formulario)->assertSessionHasErrors('foto');

    $this->assertDatabaseCount('sedes', 0);
    expect($storage->allFiles())->toBe([]);
});

test('la foto se sirve solo a usuarios autenticados y desde su sede', function (): void {
    $storage = Storage::fake('local');
    $ruta = UploadedFile::fake()->image('frente.png', 320, 180)->store('organizacion/sedes', 'local');
    $sede = Sede::create([...$this->datos, 'foto' => $ruta]);
    $otraSede = Sede::create([...$this->datos, 'nombre' => 'Otra sede']);

    $storage->assertExists($ruta);

    $this->get(route('organizacion.sedes.foto', $sede))->assertRedirect(route('login'));

    $this->actingAs(lectorOrganizacion('sedes.view'))
        ->get(route('organizacion.sedes.foto', $sede))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->get(route('organizacion.sedes.foto', $otraSede))->assertNotFound();
});
