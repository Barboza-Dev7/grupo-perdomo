<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Support\FechaOperativa;
use Modules\Organizacion\Support\SedeConfiguracion;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $this->empresa = Empresa::create(['razon_social' => 'Empresa piloto', 'nit' => '1900000001']);
    $this->area = Area::create(['nombre' => 'Posventa']);
    $this->cargo = Cargo::create(['area_id' => $this->area->id, 'nombre' => 'Mecánico']);
    $this->datosEmpleado = ['tipo_documento' => 'CC', 'numero_documento' => '001', 'nombres' => 'Ana', 'apellidos' => 'Gómez', 'activo' => '1'];
    $this->ana = Empleado::create($this->datosEmpleado);
    $this->luis = Empleado::create([...$this->datosEmpleado, 'numero_documento' => '002', 'nombres' => 'Luis']);
    $this->puesto = Puesto::create(['empresa_id' => $this->empresa->id, 'cargo_id' => $this->cargo->id, 'nombre' => 'Mecánico 01']);
    $this->datos = ['puesto_id' => $this->puesto->id, 'fecha_inicio' => FechaOperativa::hoy()->toDateString(), 'principal' => '1', 'temporal' => '0'];
});

test('registra una ocupación y la encuentra en el perfil y en el listado filtrado', function (): void {
    $perfil = route('organizacion.empleados.asignaciones.index', $this->ana);
    $crear = route('organizacion.empleados.asignaciones.create', $this->ana);
    $this->actingAs($this->admin)->get($perfil)->assertOk()->assertSee('Nueva asignación');
    $this->get($crear, ['HX-Request' => 'true', 'HX-Target' => 'asignacion-panel'])
        ->assertOk()->assertSee('<dialog', false)->assertSee('Puesto disponible')->assertDontSee('Supervisor directo');
    $this->post(route('organizacion.empleados.asignaciones.store', $this->ana), $this->datos)->assertRedirect($perfil)->assertSessionHasNoErrors();
    $asignacion = $this->ana->asignaciones()->sole();
    expect($asignacion->puesto_id)->toBe($this->puesto->id)
        ->and(Schema::hasColumn('asignaciones', 'empresa_id'))->toBeFalse()
        ->and(Schema::hasColumn('asignaciones', 'supervisor_asignacion_id'))->toBeFalse();
    $this->get($perfil)->assertOk()->assertSee('Mecánico 01');
    $this->get(route('organizacion.asignaciones.index', ['empresa' => $this->empresa->id, 'estado' => 'asignados']))
        ->assertOk()->assertSee('Ana Gómez')->assertDontSee('Luis Gómez');
});

test('exige elegir principal o secundaria y conserva la duración como opción independiente', function (): void {
    $ruta = route('organizacion.empleados.asignaciones.store', $this->ana);
    $this->actingAs($this->admin)->post($ruta, [...$this->datos, 'principal' => null, 'temporal' => '1', 'fecha_fin' => FechaOperativa::hoy()->addWeek()->toDateString()])
        ->assertSessionHasErrors(['principal' => 'Selecciona si la asignación es principal o secundaria.']);
    $this->assertDatabaseCount('asignaciones', 0);

    $fin = FechaOperativa::hoy()->addWeek()->toDateString();
    $this->post($ruta, [...$this->datos, 'temporal' => '1', 'fecha_fin' => $fin])->assertSessionHasNoErrors();
    $asignacion = $this->ana->asignaciones()->sole();
    expect($asignacion->principal)->toBeTrue()->and($asignacion->temporal)->toBeTrue();

    $this->patch(route('organizacion.empleados.asignaciones.update', [$this->ana, $asignacion]), [
        'activo' => '1', 'temporal' => '0', 'fecha_fin' => $fin,
    ])->assertSessionHasErrors('principal');
    expect($asignacion->refresh()->principal)->toBeTrue()->and($asignacion->temporal)->toBeTrue();
});

test('permite varias plazas simultáneas pero solo una principal por empleado y periodo', function (): void {
    $segundo = Puesto::create(['empresa_id' => $this->empresa->id, 'cargo_id' => $this->cargo->id, 'nombre' => 'Mecánico 02']);
    $ruta = route('organizacion.empleados.asignaciones.store', $this->ana);
    $this->actingAs($this->admin)->post($ruta, [...$this->datos, 'principal' => '1'])->assertSessionHasNoErrors();
    $this->post($ruta, [...$this->datos, 'principal' => '1', 'puesto_id' => $segundo->id])->assertSessionHasErrors('principal');
    $this->post($ruta, [...$this->datos, 'puesto_id' => $segundo->id, 'principal' => '0'])->assertSessionHasNoErrors();
    $secundaria = $this->ana->asignaciones()->where('puesto_id', $segundo->id)->sole();
    expect($secundaria->principal)->toBeFalse()->and($secundaria->temporal)->toBeFalse()->and($secundaria->fecha_fin)->toBeNull();
    $this->assertDatabaseCount('asignaciones', 2);
    expect(fn () => DB::transaction(fn () => $this->ana->asignaciones()->create([
        'puesto_id' => $segundo->id, 'fecha_inicio' => FechaOperativa::hoy()->toDateString(), 'principal' => true,
    ])))->toThrow(QueryException::class);
});

test('la fecha de inicio sugerida sigue la fecha de Bogotá alrededor de medianoche UTC', function (): void {
    $this->travelTo(Carbon::parse('2026-12-11 01:05:00', 'UTC'));
    $this->actingAs($this->admin)->get(route('organizacion.empleados.asignaciones.create', $this->ana), ['HX-Target' => 'asignacion-panel'])
        ->assertOk()->assertSee('2026-12-10')->assertDontSee('2026-12-11');
    $this->travelBack();
});

test('un cambio efectivo de tipo conserva el periodo anterior de la asignación', function (): void {
    $inicio = FechaOperativa::hoy()->subWeek()->toDateString();
    $cambio = FechaOperativa::hoy()->addDays(2)->toDateString();
    $registro = $this->ana->asignaciones()->create([...$this->datos, 'fecha_inicio' => $inicio]);
    $ruta = route('organizacion.empleados.asignaciones.update', [$this->ana, $registro]);

    $datos = ['activo' => '1', 'principal' => '0', 'temporal' => '0'];
    $this->actingAs($this->admin)->patch($ruta, [...$datos, 'fecha_cambio' => FechaOperativa::hoy()->subDay()->toDateString()])
        ->assertSessionHasErrors('fecha_cambio');
    $this->patch($ruta, [...$datos, 'fecha_cambio' => $cambio, 'fecha_fin' => FechaOperativa::hoy()->toDateString()])
        ->assertSessionHasErrors('fecha_fin');
    $this->assertDatabaseCount('asignaciones', 1);

    $this->patch($ruta, [...$datos, 'fecha_cambio' => $cambio])->assertSessionHasNoErrors();
    $anterior = $registro->refresh();
    $nuevo = $this->ana->asignaciones()->where('id', '<>', $registro->id)->sole();
    expect($anterior->principal)->toBeTrue()
        ->and($anterior->fecha_inicio->toDateString())->toBe($inicio)
        ->and($anterior->fecha_fin->toDateString())->toBe(FechaOperativa::hoy()->addDay()->toDateString())
        ->and($nuevo->fecha_inicio->toDateString())->toBe($cambio)
        ->and($nuevo->principal)->toBeFalse()
        ->and($nuevo->fecha_fin)->toBeNull();
});

test('si se retira el área de la sede se conserva la ocupación y se oculta el puesto para altas', function (): void {
    $sede = $this->empresa->sedes()->create(['nombre' => 'Sede', 'departamento' => 'Magdalena', 'ciudad' => 'Santa Marta', 'direccion' => 'Calle']);
    $this->puesto->update(['sede_id' => $sede->id]);
    $sede->areas()->attach($this->area, ['activo' => true]);
    $this->ana->asignaciones()->create($this->datos);
    app(SedeConfiguracion::class)->actualizar($sede, ['areas' => [], 'marcas' => []]);

    $this->actingAs($this->admin)->get(route('organizacion.empleados.asignaciones.create', $this->luis), ['HX-Target' => 'asignacion-panel'])
        ->assertOk()->assertDontSee($this->puesto->nombre);
    $this->post(route('organizacion.empleados.asignaciones.store', $this->luis), $this->datos)
        ->assertSessionHasErrors('puesto_id');
    $this->get(route('organizacion.empleados.asignaciones.index', $this->ana))->assertOk()->assertSee($this->puesto->nombre);
    $this->assertDatabaseCount('asignaciones', 1);
});

test('rechaza periodos superpuestos para empleados diferentes y admite fechas consecutivas', function (): void {
    $fin = FechaOperativa::hoy()->addWeek();
    $this->ana->asignaciones()->create([...$this->datos, 'fecha_fin' => $fin->toDateString()]);
    $ruta = route('organizacion.empleados.asignaciones.store', $this->luis);
    $this->actingAs($this->admin)->post($ruta, [...$this->datos, 'fecha_inicio' => $fin->toDateString()])
        ->assertSessionHasErrors('puesto_id');
    expect(fn () => DB::transaction(fn () => $this->luis->asignaciones()->create([...$this->datos, 'fecha_inicio' => $fin->toDateString()])))
        ->toThrow(QueryException::class, 'asignaciones_puesto_periodo_excl');
    $this->post($ruta, [...$this->datos, 'fecha_inicio' => $fin->copy()->addDay()->toDateString()])->assertSessionHasNoErrors();
    $this->assertDatabaseCount('asignaciones', 2);
});

test('una plaza temporal exige fecha final y un traslado finaliza el periodo anterior', function (): void {
    $destino = Puesto::create(['empresa_id' => $this->empresa->id, 'cargo_id' => $this->cargo->id, 'nombre' => 'Mecánico 02']);
    $anterior = $this->ana->asignaciones()->create([...$this->datos, 'fecha_inicio' => FechaOperativa::hoy()->subWeek()->toDateString(), 'principal' => true]);
    $ruta = route('organizacion.empleados.asignaciones.store', $this->ana);
    $this->actingAs($this->admin)->post($ruta, [...$this->datos, 'puesto_id' => $destino->id, 'temporal' => '1'])
        ->assertSessionHasErrors('fecha_fin');
    $this->post($ruta, [...$this->datos, 'puesto_id' => $destino->id, 'principal' => '1', 'traslado_desde' => $anterior->id])
        ->assertSessionHasNoErrors();
    expect($anterior->refresh()->fecha_fin->toDateString())->toBe(FechaOperativa::hoy()->subDay()->toDateString())
        ->and($this->ana->asignaciones()->where('puesto_id', $destino->id)->sole()->principal)->toBeTrue();
});

test('se conservan las fechas futuras y la baja libera las plazas sin tocar la estructura', function (): void {
    $actual = $this->ana->asignaciones()->create([
        ...$this->datos, 'fecha_inicio' => FechaOperativa::hoy()->subWeek()->toDateString(), 'fecha_fin' => FechaOperativa::hoy()->addWeek()->toDateString(),
    ]);
    $futura = $this->ana->asignaciones()->create([...$this->datos, 'fecha_inicio' => FechaOperativa::hoy()->addWeeks(2)->toDateString()]);
    expect($futura->estadoEn(FechaOperativa::hoy()->toDateString()))->toBe('Programada');
    $this->actingAs($this->admin)->patch(route('organizacion.empleados.update', $this->ana), [
        ...$this->datosEmpleado, 'activo' => '0', 'fecha_salida' => FechaOperativa::hoy()->toDateString(),
    ])->assertSessionHasNoErrors();
    expect($actual->refresh()->fecha_fin->toDateString())->toBe(FechaOperativa::hoy()->subDay()->toDateString())
        ->and($futura->refresh()->activo)->toBeFalse()
        ->and($this->puesto->refresh()->activo)->toBeTrue()
        ->and($this->puesto->asignaciones()->count())->toBe(2);
});

test('conserva el cargo y el área históricos tras mover el cargo y dar de baja al empleado', function (): void {
    $ayer = FechaOperativa::hoy()->subDay()->toDateString();
    $asignacion = $this->ana->asignaciones()->create([...$this->datos, 'fecha_inicio' => $ayer]);
    $nuevaArea = Area::create(['nombre' => 'Compras']);
    $this->actingAs($this->admin)->patch(route('organizacion.cargos.update', $this->cargo), [
        'area_id' => $nuevaArea->id, 'nombre' => 'Analista de compras', 'activo' => '1',
    ])->assertSessionHasNoErrors();
    $this->patch(route('organizacion.empleados.update', $this->ana), [
        ...$this->datosEmpleado, 'activo' => '0', 'fecha_salida' => FechaOperativa::hoy()->toDateString(),
    ])->assertSessionHasNoErrors();
    expect($this->ana->asignaciones()->vigentes($ayer)->sole()->id)->toBe($asignacion->id)
        ->and($this->ana->asignaciones()->vigentesConEmpleadoActivo($ayer)->exists())->toBeFalse()
        ->and($this->ana->asignaciones()->vigentes(FechaOperativa::hoy()->toDateString())->exists())->toBeFalse()
        ->and($asignacion->refresh()->estructuraCargoHistorica())->toMatchArray(['cargo' => 'Mecánico', 'area' => 'Posventa']);
    $this->get(route('organizacion.empleados.asignaciones.index', $this->ana))->assertOk()->assertSee('Posventa')->assertDontSee('Analista de compras');
});

test('un puesto sin base necesita al menos una empresa activa de su cobertura para nuevas asignaciones', function (): void {
    $segunda = Empresa::create(['razon_social' => 'Segunda empresa', 'nit' => '1900000002']);
    $externa = Empresa::create(['razon_social' => 'Empresa fuera del alcance', 'nit' => '1900000003']);
    $regional = Puesto::create(['nombre' => 'Regional', 'cargo_id' => $this->cargo->id, 'cobertura' => 'empresas']);
    $regional->empresasCobertura()->attach([$this->empresa->id, $segunda->id]);
    $grupo = Puesto::create(['nombre' => 'Grupo', 'cargo_id' => $this->cargo->id, 'cobertura' => 'grupo']);
    $this->empresa->update(['activa' => false]);
    $segunda->update(['activa' => false]);

    $ruta = route('organizacion.empleados.asignaciones.store', $this->ana);
    $this->actingAs($this->admin)->post($ruta, [...$this->datos, 'puesto_id' => $regional->id])->assertSessionHasErrors('puesto_id');
    expect(Puesto::query()->habilitados()->whereKey($grupo->id)->exists())->toBeTrue();
    $externa->update(['activa' => false]);
    $this->post($ruta, [...$this->datos, 'puesto_id' => $grupo->id])->assertSessionHasErrors('puesto_id');

    $segunda->update(['activa' => true]);
    $this->post($ruta, [...$this->datos, 'puesto_id' => $regional->id])->assertSessionHasNoErrors();
});

test('un lector consulta asignaciones y el enlace de edición respeta el empleado de la ruta', function (): void {
    $ocupacion = $this->ana->asignaciones()->create($this->datos);
    $this->actingAs($this->admin)->get(route('organizacion.empleados.asignaciones.edit', [$this->luis, $ocupacion]))->assertNotFound();
    $this->actingAs(lectorOrganizacion('asignaciones.view'))->get(route('organizacion.empleados.asignaciones.index', $this->ana))
        ->assertOk()->assertSee('Mecánico 01')->assertDontSee('Nueva asignación');
    $this->post(route('organizacion.empleados.asignaciones.store', $this->luis), $this->datos)->assertForbidden();
});
