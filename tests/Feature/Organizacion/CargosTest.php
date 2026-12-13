<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Cargo;
use Spatie\Permission\Models\Role;

test('un administrador crea y edita un cargo y puede filtrar el listado', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $area = Area::create(['nombre' => 'Posventa']);
    $departamento = $area->departamentos()->create(['nombre' => 'Taller']);
    $index = route('organizacion.cargos.index');

    $this->actingAs($admin)->get(route('organizacion.index'))
        ->assertOk()->assertSee('data-panel-open="cargos"', false);
    $this->get(route('organizacion.cargos.create'))
        ->assertOk()->assertSee('Nuevo cargo')->assertSee('Taller');

    $this->post(route('organizacion.cargos.store'), [
        'area_id' => $area->id,
        'nombre' => '  Jefe   de taller ',
        'activo' => '1',
    ])->assertRedirect($index)->assertSessionHasNoErrors();

    $cargo = Cargo::sole();
    expect($cargo->nombre)->toBe('Jefe de taller')
        ->and($cargo->departamento_id)->toBeNull();

    $this->get(route('organizacion.cargos.edit', $cargo))->assertOk()->assertSee('Editar cargo');
    $this->patch(route('organizacion.cargos.update', $cargo), [
        'area_id' => $area->id,
        'departamento_id' => $departamento->id,
        'nombre' => $cargo->nombre,
        'descripcion' => 'Supervisa el taller.',
        'activo' => '0',
    ])->assertRedirect($index)->assertSessionHasNoErrors();

    $this->assertDatabaseHas('cargos', [
        'id' => $cargo->id,
        'departamento_id' => $departamento->id,
        'activo' => false,
    ]);

    Cargo::create(['area_id' => $area->id, 'nombre' => 'Asesor de servicio']);
    $this->get(route('organizacion.cargos.index', ['buscar' => 'jefe', 'area' => $area->id, 'estado' => 'inactivo']), ['HX-Request' => 'true'])
        ->assertOk()->assertHeader('X-Panel-Fragment', 'true')
        ->assertSee('Jefe de taller')->assertDontSee('Asesor de servicio');

    $this->patch(route('organizacion.cargos.update', $cargo), [
        'area_id' => $area->id,
        'departamento_id' => '',
        'nombre' => $cargo->nombre,
        'activo' => '1',
    ])->assertRedirect($index)->assertSessionHasNoErrors();
    expect($cargo->refresh()->departamento_id)->toBeNull();
});

test('la aplicación y la base de datos impiden vincular departamentos de otra area', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $posventa = Area::create(['nombre' => 'Posventa']);
    $comercial = Area::create(['nombre' => 'Comercial']);
    $departamento = $posventa->departamentos()->create(['nombre' => 'Taller']);
    $datos = ['area_id' => $comercial->id, 'nombre' => 'Mecánico', 'activo' => '1'];

    $this->actingAs($admin)->post(route('organizacion.cargos.store'), $datos + ['departamento_id' => $departamento->id])
        ->assertSessionHasErrors('departamento_id');
    $this->assertDatabaseCount('cargos', 0);

    $cargo = Cargo::create([
        'area_id' => $posventa->id,
        'departamento_id' => $departamento->id,
        'nombre' => 'Mecánico',
    ]);

    $this->patch(route('organizacion.cargos.update', $cargo), $datos)
        ->assertSessionHasErrors('departamento_id');

    expect(fn () => $cargo->update(['area_id' => $comercial->id]))->toThrow(QueryException::class);
});

test('solo un administrador puede escribir cargos', function (): void {
    $area = Area::create(['nombre' => 'Posventa']);
    $cargo = Cargo::create(['area_id' => $area->id, 'nombre' => 'Mecánico']);
    $datos = ['area_id' => $area->id, 'nombre' => 'Otro cargo', 'activo' => '1'];

    $this->actingAs(lectorOrganizacion('cargos.view'))->get(route('organizacion.cargos.index'))
        ->assertOk()->assertSee('Mecánico')->assertDontSee('Nuevo cargo')->assertDontSee('Editar Mecánico');
    $this->get(route('organizacion.cargos.create'))->assertForbidden();
    $this->get(route('organizacion.cargos.edit', $cargo))->assertForbidden();
    $this->post(route('organizacion.cargos.store'), $datos)->assertForbidden();
    $this->patch(route('organizacion.cargos.update', $cargo), $datos)->assertForbidden();
});
