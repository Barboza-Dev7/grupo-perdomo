<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $this->ana = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '123', 'nombres' => 'Ana', 'apellidos' => 'Gómez']);
    $this->luis = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '456', 'nombres' => 'Luis', 'apellidos' => 'Mora']);
    $this->empresa = Empresa::create(['razon_social' => 'Empresa piloto', 'nit' => '1900000001']);
    $this->area = Area::create(['nombre' => 'Posventa']);
    $this->cargo = Cargo::create(['area_id' => $this->area->id, 'nombre' => 'Mecánico']);
    $this->datos = ['empresa_id' => $this->empresa->id, 'cargo_id' => $this->cargo->id, 'fecha_inicio' => today()->toDateString(), 'activo' => '1'];
});

test('el perfil registra varios cargos, filtra por asignaciones vigentes y conserva el historial', function (): void {
    $index = route('organizacion.asignaciones.index');
    $perfil = route('organizacion.empleados.asignaciones.index', $this->ana);
    $form = route('organizacion.empleados.asignaciones.create', $this->ana);
    $store = route('organizacion.empleados.asignaciones.store', $this->ana);
    $this->actingAs($this->admin)->get(route('organizacion.index'))
        ->assertOk()->assertSee('data-panel-open="asignaciones"', false);
    $this->get(route('organizacion.empleados.show', $this->ana))->assertOk()->assertSee('Asignaciones laborales');
    $this->get($perfil)->assertOk()->assertSee('Nueva asignación');
    $this->get($form, ['HX-Request' => 'true', 'HX-Target' => 'asignacion-panel'])
        ->assertOk()->assertSee('<dialog', false)->assertDontSee('<!DOCTYPE', false);
    $this->post($store, $this->datos)->assertRedirect($perfil)->assertSessionHasNoErrors();
    $otroCargo = Cargo::create(['area_id' => $this->area->id, 'nombre' => 'Jefe de taller']);
    $this->post($store, [...$this->datos, 'cargo_id' => $otroCargo->id])->assertRedirect($perfil)->assertSessionHasNoErrors();

    $asignacion = $this->ana->asignaciones()->where('cargo_id', $this->cargo->id)->sole();
    $this->get(route('organizacion.empleados.asignaciones.edit', [$this->ana, $asignacion]))
        ->assertOk()->assertSee('Editar asignación laboral');
    $this->get($index.'?estado=asignados', ['HX-Request' => 'true'])->assertOk()
        ->assertHeader('X-Panel-Fragment', 'true')->assertSee('Ana Gómez')->assertSee('Mecánico')->assertSee('Jefe de taller')->assertDontSee('Luis Mora');
    $this->get($index.'?estado=sin-asignacion')->assertOk()->assertSee('Luis Mora')->assertDontSee('Ana Gómez');

    $this->patch(route('organizacion.empleados.asignaciones.update', [$this->ana, $asignacion]), [
        ...$this->datos, 'fecha_fin' => today()->toDateString(), 'activo' => '0',
    ])->assertRedirect($perfil)->assertSessionHasNoErrors();
    $this->get($perfil)->assertOk()->assertSee('Histórica')->assertSee('Vigente');
    $this->post($store, $this->datos)->assertRedirect($perfil)->assertSessionHasNoErrors();
});

test('se valida la sede, el área habilitada, las fechas y los duplicados corporativos', function (): void {
    $store = route('organizacion.empleados.asignaciones.store', $this->ana);
    $sede = $this->empresa->sedes()->create([
        'nombre' => 'Sede piloto', 'departamento' => 'Magdalena', 'ciudad' => 'Santa Marta', 'direccion' => 'Calle 20',
    ]);
    $otraEmpresa = Empresa::create(['razon_social' => 'Otra empresa', 'nit' => '1900000002']);
    $this->actingAs($this->admin)->post($store, [...$this->datos, 'empresa_id' => $otraEmpresa->id, 'sede_id' => $sede->id])
        ->assertSessionHasErrors('sede_id');
    $this->post($store, [...$this->datos, 'sede_id' => $sede->id])->assertSessionHasErrors('cargo_id');
    $sede->areas()->attach($this->area, ['activo' => true]);
    $this->post($store, [...$this->datos, 'sede_id' => $sede->id])->assertSessionHasNoErrors();
    $this->post($store, [...$this->datos, 'fecha_fin' => today()->subDay()->toDateString()])->assertSessionHasErrors('fecha_fin');
    $this->post($store, $this->datos)->assertSessionHasNoErrors();
    $this->post($store, $this->datos)->assertSessionHasErrors('cargo_id');
    $this->assertDatabaseCount('asignaciones', 2);
    expect(fn () => $this->ana->asignaciones()->create($this->datos))->toThrow(QueryException::class, 'asignaciones_periodo_excl');
});

test('se comprueba la supervisión, el dueño del registro y los permisos', function (): void {
    $luis = $this->luis->asignaciones()->create($this->datos);
    $ana = $this->ana->asignaciones()->create([...$this->datos, 'supervisor_asignacion_id' => $luis->id]);
    $actualizar = route('organizacion.empleados.asignaciones.update', [$this->luis, $luis]);
    $this->actingAs($this->admin)->patch($actualizar, [...$this->datos, 'supervisor_asignacion_id' => $ana->id])
        ->assertSessionHasErrors('supervisor_asignacion_id');
    $this->patch($actualizar, [...$this->datos, 'supervisor_asignacion_id' => $luis->id])
        ->assertSessionHasErrors('supervisor_asignacion_id');
    $this->patch(route('organizacion.empleados.asignaciones.update', [$this->luis, $ana]), $this->datos)->assertNotFound();

    $otroCargo = Cargo::create(['area_id' => $this->area->id, 'nombre' => 'Jefe de taller']);
    $formulario = route('organizacion.empleados.asignaciones.create', $this->ana);
    $crear = route('organizacion.empleados.asignaciones.store', $this->ana);
    $this->post($crear, [
        ...$this->datos, 'cargo_id' => $otroCargo->id, 'supervisor_asignacion_id' => $luis->id,
        'fecha_inicio' => today()->subDay()->toDateString(),
    ])->assertRedirect($formulario)->assertSessionHasErrors('supervisor_asignacion_id');
    $this->post($crear, [
        ...$this->datos, 'cargo_id' => $otroCargo->id, 'supervisor_asignacion_id' => $luis->id,
    ])->assertSessionHasNoErrors();

    $this->ana->update(['activo' => false]);
    $this->post(route('organizacion.empleados.asignaciones.store', $this->ana), $this->datos)->assertSessionHasErrors('empleado');

    $this->actingAs(User::factory()->create())->get(route('organizacion.empleados.asignaciones.index', $this->luis))
        ->assertOk()->assertSee('Mecánico')->assertDontSee('Nueva asignación');
    $this->patch($actualizar, $this->datos)->assertForbidden();
});

test('crea una asignación corporativa independiente por cada empresa seleccionada', function (): void {
    $segunda = Empresa::create(['razon_social' => 'Segunda empresa', 'nit' => '1900000002']);
    $tercera = Empresa::create(['razon_social' => 'Tercera empresa', 'nit' => '1900000003']);
    $empresas = [$this->empresa->id, $segunda->id, $tercera->id];
    $datos = [
        'varias_empresas' => '1',
        'empresa_ids' => $empresas,
        'cargo_id' => $this->cargo->id,
        'fecha_inicio' => $this->datos['fecha_inicio'],
        'fecha_fin' => today()->addMonth()->toDateString(),
        'activo' => '1',
    ];

    $store = route('organizacion.empleados.asignaciones.store', $this->ana);
    $perfil = route('organizacion.empleados.asignaciones.index', $this->ana);
    $this->actingAs($this->admin)->get(route('organizacion.empleados.asignaciones.create', $this->ana))
        ->assertOk()->assertSee('name="empresa_ids[]"', false)->assertSee('Asignar el cargo en varias empresas');
    $this->post($store, $datos)->assertRedirect($perfil)->assertSessionHasNoErrors()
        ->assertSessionHas('asignacion_status', 'Se registraron 3 asignaciones corporativas.');

    foreach ($empresas as $empresa) {
        $this->assertDatabaseHas('asignaciones', [
            'empleado_id' => $this->ana->id,
            'empresa_id' => $empresa,
            'cargo_id' => $this->cargo->id,
            'sede_id' => null,
            'supervisor_asignacion_id' => null,
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin' => $datos['fecha_fin'],
            'activo' => true,
        ]);
    }
    $this->assertDatabaseCount('asignaciones', 3);

    $asignacion = $this->ana->asignaciones()->where('empresa_id', $segunda->id)->sole();
    $editar = route('organizacion.empleados.asignaciones.edit', [$this->ana, $asignacion]);
    $actualizar = route('organizacion.empleados.asignaciones.update', [$this->ana, $asignacion]);
    $this->get($editar)->assertOk()->assertDontSee('name="empresa_ids[]"', false);
    $this->patch($actualizar, $datos)->assertSessionHasErrors('varias_empresas');
    $this->patch($actualizar, [...$this->datos, 'empresa_id' => $segunda->id, 'activo' => '0'])
        ->assertRedirect($perfil)->assertSessionHasNoErrors();
    expect($this->ana->asignaciones()->where('activo', true)->count())->toBe(2);
});

test('si una empresa tiene un duplicado o está inactiva se revierte todo el lote', function (): void {
    $segunda = Empresa::create(['razon_social' => 'Segunda empresa', 'nit' => '1900000002']);
    $tercera = Empresa::create(['razon_social' => 'Tercera empresa', 'nit' => '1900000003', 'activa' => false]);
    $this->ana->asignaciones()->create([...$this->datos, 'empresa_id' => $segunda->id]);

    $store = route('organizacion.empleados.asignaciones.store', $this->ana);
    $datos = [
        'varias_empresas' => '1', 'empresa_ids' => [$this->empresa->id, $segunda->id],
        'cargo_id' => $this->cargo->id, 'fecha_inicio' => $this->datos['fecha_inicio'], 'activo' => '1',
    ];
    $this->actingAs($this->admin)->post($store, $datos)->assertSessionHasErrors('cargo_id');
    $this->post($store, [...$datos, 'empresa_ids' => [$this->empresa->id, $tercera->id]])
        ->assertSessionHasErrors('empresa_ids');
    $this->post($store, [...$datos, 'empresa_ids' => []])->assertSessionHasErrors('empresa_ids');
    $this->post($store, [...$datos, 'empresa_ids' => [$this->empresa->id, $this->empresa->id]])
        ->assertSessionHasErrors('empresa_ids.0');
    $this->post($store, [...$datos, 'sede_id' => 1, 'supervisor_asignacion_id' => 1])
        ->assertSessionHasErrors(['sede_id', 'supervisor_asignacion_id']);
    $this->assertDatabaseMissing('asignaciones', ['empresa_id' => $this->empresa->id]);
    $this->assertDatabaseCount('asignaciones', 1);
});

test('el guardado múltiple aplica el supervisor elegido a cada empresa y rechaza los cruces de empresa', function (): void {
    $otraEmpresa = Empresa::create(['razon_social' => 'Segunda empresa', 'nit' => '1900000002']);
    $supervisorPrimera = $this->luis->asignaciones()->create($this->datos);
    $supervisorSegunda = $this->luis->asignaciones()->create([...$this->datos, 'empresa_id' => $otraEmpresa->id]);
    $store = route('organizacion.empleados.asignaciones.store', $this->ana);
    $datos = [
        'varias_empresas' => '1',
        'empresa_ids' => [$this->empresa->id, $otraEmpresa->id],
        'cargo_id' => $this->cargo->id,
        'fecha_inicio' => $this->datos['fecha_inicio'],
        'activo' => '1',
    ];

    $this->actingAs($this->admin)->post($store, [
        ...$datos,
        'supervisores_empresa' => [$otraEmpresa->id => $supervisorPrimera->id],
    ])->assertSessionHasErrors("supervisores_empresa.{$otraEmpresa->id}");
    $this->post($store, [
        ...$datos, 'supervisores_empresa' => [99999 => $supervisorPrimera->id],
    ])->assertSessionHasErrors('supervisores_empresa');
    expect($this->ana->asignaciones()->count())->toBe(0);

    $this->post($store, [
        ...$datos,
        'supervisores_empresa' => [
            $this->empresa->id => $supervisorPrimera->id,
            $otraEmpresa->id => $supervisorSegunda->id,
        ],
    ])->assertRedirect(route('organizacion.empleados.asignaciones.index', $this->ana))->assertSessionHasNoErrors();

    expect($this->ana->asignaciones()->pluck('supervisor_asignacion_id', 'empresa_id')->all())->toMatchArray([
        $this->empresa->id => $supervisorPrimera->id,
        $otraEmpresa->id => $supervisorSegunda->id,
    ]);
});
