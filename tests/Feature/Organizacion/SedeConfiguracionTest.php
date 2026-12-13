<?php

use App\Models\User;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Marca;
use Modules\Organizacion\Models\Sede;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $empresa = Empresa::create(['razon_social' => 'Empresa piloto', 'nit' => '123456789']);
    $this->sede = $empresa->sedes()->create([
        'nombre' => 'Sede central',
        'departamento' => 'Magdalena',
        'ciudad' => 'Santa Marta',
        'direccion' => 'Carrera 10',
        'activo' => true,
    ]);
    $this->area = Area::create(['nombre' => 'Posventa', 'activo' => true]);
    $this->marca = Marca::create(['nombre' => 'Marca de prueba', 'activo' => true]);
});

test('guardar y reactivar asociaciones reutiliza el mismo registro de la sede', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $otraSede = $this->sede->replicate();
    $otraSede->nombre = 'Otra sede';
    $otraSede->save();
    $otraSede->areas()->attach($this->area, ['activo' => true]);

    $this->actingAs($admin)
        ->get(route('organizacion.sedes.configuracion', $this->sede), ['HX-Request' => 'true'])
        ->assertOk()
        ->assertHeader('X-Panel-Fragment', 'true')
        ->assertSee('Áreas habilitadas')
        ->assertSee('Marcas asociadas')
        ->assertSee('Guardar configuración');

    $update = route('organizacion.sedes.configuracion.update', $this->sede);
    $configuracion = route('organizacion.sedes.configuracion', $this->sede);
    $seleccion = ['areas' => [$this->area->id], 'marcas' => [$this->marca->id]];

    $this->patch($update, $seleccion)->assertRedirect($configuracion);
    $areaPivot = $this->sede->areas()->sole()->pivot->id;
    $marcaPivot = $this->sede->marcas()->sole()->pivot->id;

    $this->patch($update)->assertRedirect($configuracion);

    $this->assertDatabaseHas('sede_area', ['id' => $areaPivot, 'activo' => false]);
    $this->assertDatabaseHas('sede_marca', ['id' => $marcaPivot, 'activo' => false]);
    $this->assertDatabaseHas('sede_area', ['sede_id' => $otraSede->id, 'area_id' => $this->area->id, 'activo' => true]);

    $this->patch($update, $seleccion)->assertRedirect($configuracion);

    $this->assertDatabaseHas('sede_area', ['id' => $areaPivot, 'activo' => true]);
    $this->assertDatabaseHas('sede_marca', ['id' => $marcaPivot, 'activo' => true]);
    $this->assertDatabaseCount('sede_area', 2);
    $this->assertDatabaseCount('sede_marca', 1);
});

test('rechaza catalogos inactivos y conserva su asociacion cuando se guarda otra configuracion', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $this->sede->areas()->attach($this->area, ['activo' => true]);
    $this->sede->marcas()->attach($this->marca, ['activo' => true]);
    $this->area->update(['activo' => false]);
    $otraArea = Area::create(['nombre' => 'Comercial', 'activo' => true]);

    $configuracion = route('organizacion.sedes.configuracion', $this->sede);
    $update = route('organizacion.sedes.configuracion.update', $this->sede);

    $this->actingAs($admin)->get($configuracion)
        ->assertOk()
        ->assertSee('Posventa')
        ->assertSee('Inactiva en el catálogo');

    $this->from($configuracion)->patch($update, ['areas' => [$this->area->id], 'marcas' => []])
        ->assertRedirect($configuracion)
        ->assertSessionHasErrors('areas');

    $this->from($configuracion)->patch($update, ['areas' => [$otraArea->id], 'marcas' => [999999]])
        ->assertRedirect($configuracion)
        ->assertSessionHasErrors('marcas');

    $this->assertDatabaseMissing('sede_area', ['sede_id' => $this->sede->id, 'area_id' => $otraArea->id]);
    $this->assertDatabaseHas('sede_marca', ['sede_id' => $this->sede->id, 'marca_id' => $this->marca->id, 'activo' => true]);

    $this->patch($update, ['areas' => [$otraArea->id], 'marcas' => []])->assertRedirect($configuracion);
    $this->assertDatabaseHas('sede_area', ['sede_id' => $this->sede->id, 'area_id' => $this->area->id, 'activo' => true]);
    $this->assertDatabaseHas('sede_area', ['sede_id' => $this->sede->id, 'area_id' => $otraArea->id, 'activo' => true]);
    $this->assertDatabaseHas('sede_marca', ['sede_id' => $this->sede->id, 'marca_id' => $this->marca->id, 'activo' => false]);
});

test('un usuario sin rol admin consulta la configuracion sin poder cambiarla', function (): void {
    $this->actingAs(lectorOrganizacion('sedes.view'))
        ->get(route('organizacion.sedes.configuracion', $this->sede))
        ->assertOk()
        ->assertSee('Posventa')
        ->assertDontSee('Guardar configuración');

    $this->patch(route('organizacion.sedes.configuracion.update', $this->sede), [
        'areas' => [$this->area->id],
        'marcas' => [$this->marca->id],
    ])->assertForbidden();

    $this->assertDatabaseCount('sede_area', 0);
    $this->assertDatabaseCount('sede_marca', 0);
});
