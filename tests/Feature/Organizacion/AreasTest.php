<?php

use App\Models\User;
use Modules\Organizacion\Models\Area;
use Spatie\Permission\Models\Role;

test('un administrador crea y edita un area y sus departamentos', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));

    $this->actingAs($admin)->get(route('organizacion.areas.create'))->assertOk()->assertSee('Nueva área');
    $this->post(route('organizacion.areas.store'), [
        'nombre' => '  Posventa   regional ',
        'descripcion' => 'Servicio posterior a la venta.',
        'activo' => '1',
    ])->assertSessionHasNoErrors();

    $area = Area::sole();
    expect($area->nombre)->toBe('Posventa regional');

    $this->get(route('organizacion.areas.departamentos.create', $area))->assertOk()->assertSee('Posventa regional');
    $this->post(route('organizacion.areas.departamentos.store', $area), [
        'nombre' => 'Taller',
        'descripcion' => 'Servicio técnico.',
        'activo' => '1',
    ])->assertRedirect(route('organizacion.areas.index', ['area' => $area->id]));

    $departamento = $area->departamentos()->sole();

    $this->get(route('organizacion.areas.departamentos.edit', [$area, $departamento]))->assertOk()->assertSee('Editar departamento');
    $this->patch(route('organizacion.areas.departamentos.update', [$area, $departamento]), [
        'nombre' => 'Taller principal',
        'descripcion' => 'Diagnóstico y reparación.',
        'activo' => '1',
    ])->assertRedirect(route('organizacion.areas.index', ['area' => $area->id]));

    $this->get(route('organizacion.areas.edit', $area))->assertOk()->assertSee('Editar área');
    $this->patch(route('organizacion.areas.update', $area), [
        'nombre' => 'Posventa regional',
        'activo' => '0',
    ])->assertRedirect(route('organizacion.areas.index', ['area' => $area->id]));

    expect($area->fresh()->activo)->toBeFalse()
        ->and($departamento->fresh()->activo)->toBeTrue()
        ->and($departamento->fresh()->area_id)->toBe($area->id)
        ->and($departamento->fresh()->nombre)->toBe('Taller principal');

    $this->get(route('organizacion.areas.index', ['area' => $area->id, 'buscar' => 'Posventa']), ['HX-Request' => 'true'])
        ->assertOk()
        ->assertHeader('X-Panel-Fragment', 'true')
        ->assertSee('Taller principal')
        ->assertSee('Departamentos (1)');
});

test('el nombre de un area es unico sin distinguir mayusculas', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    Area::create(['nombre' => 'Posventa', 'activo' => true]);

    $this->actingAs($admin)
        ->from(route('organizacion.areas.create'))
        ->post(route('organizacion.areas.store'), ['nombre' => 'POSVENTA', 'activo' => '1'])
        ->assertRedirect(route('organizacion.areas.create'))
        ->assertSessionHasErrors('nombre');

    $this->assertDatabaseCount('areas', 1);
});

test('un departamento no se puede editar desde otra area', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $area = Area::create(['nombre' => 'Posventa', 'activo' => true]);
    $otraArea = Area::create(['nombre' => 'Comercial', 'activo' => true]);
    $departamento = $area->departamentos()->create(['nombre' => 'Taller', 'activo' => true]);

    $this->actingAs($admin)->get(route('organizacion.areas.departamentos.edit', [$otraArea, $departamento]))->assertNotFound();
    $this->patch(route('organizacion.areas.departamentos.update', [$otraArea, $departamento]), [
        'nombre' => 'Otro nombre',
        'activo' => '0',
    ])->assertNotFound();

    $this->assertDatabaseHas('departamentos', ['id' => $departamento->id, 'area_id' => $area->id, 'nombre' => 'Taller']);
});

test('un usuario sin rol admin puede consultar pero no administrar areas ni departamentos', function (): void {
    $area = Area::create(['nombre' => 'Posventa', 'activo' => true]);
    $departamento = $area->departamentos()->create(['nombre' => 'Taller', 'activo' => true]);
    $datos = ['nombre' => 'Intento de cambio', 'activo' => '1'];

    $this->actingAs(lectorOrganizacion('areas.view'))
        ->get(route('organizacion.areas.index', ['area' => $area->id]))
        ->assertOk()
        ->assertSee('Taller')
        ->assertDontSee('Nueva área')
        ->assertDontSee('Nuevo departamento');

    $this->post(route('organizacion.areas.store'), $datos)->assertForbidden();
    $this->patch(route('organizacion.areas.update', $area), $datos)->assertForbidden();
    $this->post(route('organizacion.areas.departamentos.store', $area), $datos)->assertForbidden();
    $this->patch(route('organizacion.areas.departamentos.update', [$area, $departamento]), $datos)->assertForbidden();

    $this->assertDatabaseCount('areas', 1);
    $this->assertDatabaseCount('departamentos', 1);
});
