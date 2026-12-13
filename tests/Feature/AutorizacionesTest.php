<?php

use App\Models\Autorizacion;
use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Support\FechaOperativa;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(PermisosSeeder::class);
    $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $this->cuenta = User::factory()->create();
    $this->empresa = Empresa::create(['razon_social' => 'Empresa de prueba', 'nit' => '7559']);
    $datos = ['departamento' => 'Magdalena', 'ciudad' => 'Santa Marta', 'direccion' => 'Calle 5'];
    $this->sede = $this->empresa->sedes()->create($datos + ['nombre' => 'Primera sede']);
    $this->otra = $this->empresa->sedes()->create($datos + ['nombre' => 'Segunda sede']);
    $this->hoy = FechaOperativa::hoy()->toDateString();
    $this->rol = Role::findOrCreate('lector', 'web')->givePermissionTo('organization.sedes.view');
});

test('un administrador configura, duplica y protege los roles y sus plantillas', function () {
    $this->actingAs($this->admin)->get(route('control-acceso.roles.index'))->assertOk();
    $this->get(route('control-acceso.roles.create'))->assertOk();
    $cargo = Cargo::create(['nombre' => 'Jefe', 'area_id' => Area::create(['nombre' => 'Taller'])->id]);
    $datos = ['nombre' => 'Consulta de sedes', 'activo' => 1, 'cargos' => [$cargo->id],
        'permisos' => [Permission::findByName('organization.sedes.view')->id]];
    $this->post(route('control-acceso.roles.store'), $datos)->assertSessionHasNoErrors();
    $rol = Role::findByName('consulta_de_sedes');
    expect($cargo->rolesPredeterminados()->sole()->id)->toBe($rol->id);
    $this->get(route('control-acceso.roles.edit', $rol))->assertOk()->assertSee('Consulta de sedes');
    $this->get(route('control-acceso.roles.create', ['copiar' => $rol->id]))->assertOk();
    $this->patch(route('control-acceso.roles.update', $rol), $datos + ['revision' => 0])->assertSessionHasErrors('revision');
    $this->patch(route('control-acceso.roles.update', Role::findByName('admin')), $datos)->assertForbidden();
    $this->actingAs($this->cuenta)->post(route('control-acceso.roles.store'), $datos)->assertForbidden();
});

test('el alcance se comprueba en la lista, el registro y después de la revocación', function () {
    $url = route('control-acceso.autorizaciones.store');
    $datos = ['user_id' => $this->cuenta->id, 'role_id' => $this->rol->id, 'alcance' => 'sedes', 'sedes' => [$this->sede->id], 'inicio' => $this->hoy];
    $this->actingAs($this->admin)->post($url, $datos)->assertSessionHasNoErrors();
    $this->post($url, $datos)->assertSessionHasErrors('role_id');
    $this->get(route('control-acceso.autorizaciones.index', ['usuario' => $this->cuenta->id]))->assertOk()->assertSee('Primera sede');
    $this->actingAs($this->cuenta)->get(route('organizacion.sedes.index'))->assertOk()->assertSee('Primera sede')->assertDontSee('Segunda sede');
    $this->get(route('organizacion.sedes.show', $this->sede))->assertOk();
    $this->get(route('organizacion.sedes.show', $this->otra))->assertForbidden();
    $this->get(route('organizacion.sedes.edit', $this->sede))->assertForbidden();
    $this->actingAs($this->admin)->patch(route('control-acceso.autorizaciones.revoke', Autorizacion::sole()))->assertRedirect();
    $this->actingAs($this->cuenta)->get(route('organizacion.sedes.show', $this->sede))->assertForbidden();
});

test('la autorización laboral requiere el cargo sugerido y la ocupación vigente de ese usuario', function () {
    $cargo = Cargo::create(['nombre' => 'Coordinación', 'area_id' => Area::create(['nombre' => 'Taller'])->id]);
    $cargo->rolesPredeterminados()->attach($this->rol);
    $empleado = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '988', 'nombres' => 'Ana', 'apellidos' => 'López']);
    $empleado->usuario()->associate($this->cuenta)->save();
    $puesto = Puesto::create(['nombre' => 'Coordinación regional', 'cargo_id' => $cargo->id, 'empresa_id' => $this->empresa->id]);
    $ocupacion = $empleado->asignaciones()->create(['puesto_id' => $puesto->id, 'fecha_inicio' => $this->hoy]);
    $datos = ['user_id' => $this->cuenta->id, 'asignacion_id' => $ocupacion->id, 'role_id' => $this->rol->id, 'alcance' => 'puesto', 'inicio' => $this->hoy];
    $this->actingAs($this->admin)->post(route('control-acceso.autorizaciones.store'), $datos)->assertSessionHasNoErrors();
    $this->actingAs($this->cuenta)->get(route('organizacion.sedes.show', $this->otra))->assertOk();
    $puesto->empresasCobertura()->attach($this->empresa->id);
    $puesto->sedesCobertura()->attach($this->sede->id, ['empresa_id' => $this->empresa->id]);
    $this->get(route('organizacion.sedes.show', $this->sede))->assertOk();
    $this->get(route('organizacion.sedes.show', $this->otra))->assertForbidden();
    $ocupacion->update(['activo' => false]);
    $this->get(route('organizacion.sedes.show', $this->sede))->assertForbidden();
    $this->get(route('organizacion.sedes.show', $this->otra))->assertForbidden();
});

test('el cambio de tipo conserva la autorización original, su vencimiento y su revocación', function () {
    $fecha = FechaOperativa::hoy();
    $cargo = Cargo::create(['nombre' => 'Coordinador', 'area_id' => Area::create(['nombre' => 'Taller'])->id]);
    $cargo->rolesPredeterminados()->attach($this->rol);
    $empleado = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '981', 'nombres' => 'Ana', 'apellidos' => 'López']);
    $empleado->usuario()->associate($this->cuenta)->save();
    $puesto = Puesto::create(['nombre' => 'Coordinación', 'cargo_id' => $cargo->id, 'empresa_id' => $this->empresa->id]);
    $ocupacion = $empleado->asignaciones()->create(['puesto_id' => $puesto->id, 'principal' => true, 'fecha_inicio' => $fecha->copy()->subDay()]);
    $datos = ['user_id' => $this->cuenta->id, 'asignacion_id' => $ocupacion->id, 'role_id' => $this->rol->id,
        'alcance' => 'puesto', 'inicio' => $this->hoy, 'fin' => $fecha->copy()->addDay()->toDateString()];
    $this->actingAs($this->admin)->post(route('control-acceso.autorizaciones.store'), $datos)->assertSessionHasNoErrors();
    $autorizacion = Autorizacion::sole();
    $this->patch(route('organizacion.empleados.asignaciones.update', [$empleado, $ocupacion]),
        ['principal' => 0, 'temporal' => 0, 'activo' => 1])->assertSessionHasNoErrors();

    $nueva = $empleado->asignaciones()->whereKeyNot($ocupacion->id)->sole();
    $this->post(route('control-acceso.autorizaciones.store'), ['asignacion_id' => $nueva->id] + $datos)->assertSessionHasNoErrors();
    $this->assertDatabaseCount('autorizaciones_acceso', 1);
    $ruta = route('organizacion.sedes.show', $this->sede);
    $this->actingAs($this->cuenta)->get($ruta)->assertOk();
    $this->travel(2)->days();
    $this->get($ruta)->assertForbidden();
    $this->travelBack();
    $this->actingAs($this->admin)->patch(route('control-acceso.autorizaciones.revoke', $autorizacion))->assertRedirect();
    $this->actingAs($this->cuenta)->get($ruta)->assertForbidden();
});

test('un permiso de empleados por sede limita el listado, las fichas y las fotos', function () {
    $area = Area::create(['nombre' => 'Posventa']);
    $cargo = Cargo::create(['nombre' => 'Técnico', 'area_id' => $area->id]);
    $this->sede->areas()->attach($area, ['activo' => true]);
    $this->otra->areas()->attach($area, ['activo' => true]);
    $this->rol->givePermissionTo('organization.empleados.view', 'organization.puestos.view');
    $empleados = collect([$this->sede, $this->otra])->map(function ($sede) use ($cargo) {
        $puesto = Puesto::create(['nombre' => 'Técnico '.$sede->id, 'empresa_id' => $sede->empresa_id, 'sede_id' => $sede->id, 'cargo_id' => $cargo->id]);
        $empleado = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => (string) (1000 + $sede->id),
            'nombres' => $sede->nombre, 'apellidos' => 'Empleado']);
        $empleado->asignaciones()->create(['puesto_id' => $puesto->id, 'fecha_inicio' => $this->hoy]);

        return $empleado;
    });
    [$visible, $reservado] = $empleados->all();
    $this->actingAs($this->admin)->get(route('control-acceso.autorizaciones.index', ['usuario' => $this->cuenta->id]))
        ->assertOk()->assertSee('Requiere alcance de grupo')->assertSee('Consultar empleados');
    $this->post(route('control-acceso.autorizaciones.store'), ['user_id' => $this->cuenta->id, 'role_id' => $this->rol->id,
        'alcance' => 'sedes', 'sedes' => [$this->sede->id], 'inicio' => $this->hoy])->assertSessionHasNoErrors();

    $this->actingAs($this->cuenta)->get(route('organizacion.index'))->assertOk()->assertSee('data-panel-open="empleados"', false);
    $this->get(route('organizacion.empleados.index'))->assertOk()->assertSee($visible->nombres)
        ->assertDontSee($reservado->nombres)->assertViewHas('empleadosTotal', 1);
    $this->get(route('organizacion.empleados.show', $visible))->assertOk();
    $this->get(route('organizacion.empleados.show', $reservado))->assertForbidden();
    $this->get(route('organizacion.empleados.foto', $reservado))->assertForbidden();
    $this->get(route('organizacion.puestos.index'))->assertForbidden();

    $empresaAjena = Empresa::create(['razon_social' => 'Empresa ajena', 'nit' => '67559']);
    $puestoAjeno = Puesto::create(['nombre' => 'Técnico ajeno', 'cargo_id' => $cargo->id, 'empresa_id' => $empresaAjena->id]);
    $empleadoAjeno = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '81919', 'nombres' => 'Persona', 'apellidos' => 'Ajena']);
    $empleadoAjeno->asignaciones()->create(['puesto_id' => $puestoAjeno->id, 'fecha_inicio' => $this->hoy]);

    $this->actingAs($this->admin)->post(route('control-acceso.autorizaciones.store'), [
        'user_id' => $this->cuenta->id, 'role_id' => $this->rol->id, 'alcance' => 'empresas',
        'empresas' => [$this->empresa->id], 'inicio' => $this->hoy,
    ])->assertSessionHasNoErrors();
    $this->actingAs($this->cuenta)->get(route('organizacion.empleados.index'))->assertOk()
        ->assertSee($reservado->nombres)->assertDontSee('Persona Ajena')->assertViewHas('empleadosTotal', 2);
    $this->get(route('organizacion.empleados.show', $empleadoAjeno))->assertForbidden();
});

test('los permisos de distintos roles no mezclan sus sedes ni sus fechas', function () {
    $editar = Role::findOrCreate('editor', 'web')->givePermissionTo('organization.sedes.update');
    $base = ['user_id' => $this->cuenta->id, 'empresa_id' => $this->empresa->id, 'otorgada_por' => $this->admin->id, 'alcance' => 'sede'];
    Autorizacion::create($base + ['sede_id' => $this->sede->id, 'role_id' => $this->rol->id, 'inicio' => $this->hoy]);
    Autorizacion::create($base + ['sede_id' => $this->otra->id, 'role_id' => $editar->id, 'inicio' => $this->hoy]);
    Autorizacion::create($base + ['sede_id' => $this->sede->id, 'role_id' => $editar->id, 'inicio' => '2099-01-01']);
    $this->actingAs($this->cuenta)->get(route('organizacion.sedes.edit', $this->sede))->assertForbidden();
    $this->get(route('organizacion.sedes.edit', $this->otra))->assertOk();
    $editar->forceFill(['activo' => false])->save();
    $this->get(route('organizacion.sedes.edit',$this->otra))->assertForbidden();
});
