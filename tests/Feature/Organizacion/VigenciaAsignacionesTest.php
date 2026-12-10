<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Asignacion;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $this->empresa = Empresa::create(['razon_social' => 'Empresa inicial', 'nit' => '1900000001']);
    $this->destino = Empresa::create(['razon_social' => 'Empresa destino', 'nit' => '1900000002']);
    $this->area = Area::create(['nombre' => 'Posventa']);
    $this->cargo = Cargo::create(['area_id' => $this->area->id, 'nombre' => 'Taller']);
    $this->datosEmpleado = [
        'tipo_documento' => 'CC', 'numero_documento' => '001234', 'nombres' => 'Ana', 'apellidos' => 'Gómez', 'activo' => '1',
    ];
    $this->supervisor = Empleado::create($this->datosEmpleado);
    $this->empleado = Empleado::create([...$this->datosEmpleado, 'numero_documento' => '001235', 'nombres' => 'Luis']);
    $this->datos = [
        'empresa_id' => $this->empresa->id, 'cargo_id' => $this->cargo->id,
        'fecha_inicio' => today()->subWeek()->toDateString(), 'activo' => '1',
    ];
});

test('se renueva el mismo cargo en periodos consecutivos y se rechaza un día compartido', function (): void {
    $anterior = $this->empleado->asignaciones()->create([
        ...$this->datos, 'fecha_fin' => today()->subDay()->toDateString(),
    ]);
    $store = route('organizacion.empleados.asignaciones.store', $this->empleado);

    $this->actingAs($this->admin)->post($store, [
        ...$this->datos, 'fecha_inicio' => today()->subDay()->toDateString(),
    ])->assertSessionHasErrors('cargo_id');

    $this->post($store, [
        ...$this->datos, 'fecha_inicio' => today()->toDateString(), 'fecha_fin' => today()->addWeek()->toDateString(),
    ])->assertSessionHasNoErrors();

    $this->post($store, [
        ...$this->datos, 'fecha_inicio' => today()->addWeek()->addDay()->toDateString(),
    ])->assertSessionHasNoErrors();

    expect($this->empleado->asignaciones()->count())->toBe(3)
        ->and($this->empleado->asignaciones()->vigentes(today()->toDateString())->count())->toBe(1)
        ->and($anterior->refresh()->fecha_fin->toDateString())->toBe(today()->subDay()->toDateString());
});

test('la empresa de una sede o de un supervisor con historial se protege también en la base de datos', function (): void {
    $datosSede = [
        'nombre' => 'Sede inicial', 'departamento' => 'Magdalena', 'ciudad' => 'Santa Marta',
        'direccion' => 'Calle 10', 'activo' => '1',
    ];
    $sede = $this->empresa->sedes()->create($datosSede);
    $supervision = $this->supervisor->asignaciones()->create($this->datos);
    $anterior = $this->empleado->asignaciones()->create([
        ...$this->datos, 'sede_id' => $sede->id, 'supervisor_asignacion_id' => $supervision->id,
        'fecha_fin' => today()->subDay()->toDateString(),
    ]);

    $this->actingAs($this->admin)->patch(route('organizacion.sedes.update', $sede), [
        ...$datosSede, 'empresa_id' => $this->destino->id,
    ])->assertSessionHasErrors('empresa_id');

    $this->patch(route('organizacion.empleados.asignaciones.update', [$this->supervisor, $supervision]), [
        ...$this->datos, 'empresa_id' => $this->destino->id,
    ])->assertSessionHasErrors('empresa_id');

    expect(fn () => DB::transaction(fn () => $sede->update(['empresa_id' => $this->destino->id])))
        ->toThrow(QueryException::class, 'asignaciones_sede_empresa_foreign');
    expect(fn () => DB::transaction(fn () => $supervision->update(['empresa_id' => $this->destino->id])))
        ->toThrow(QueryException::class, 'asignaciones_supervisor_empresa_foreign');

    $this->post(route('organizacion.empleados.asignaciones.store', $this->supervisor), [
        ...$this->datos, 'empresa_id' => $this->destino->id, 'fecha_inicio' => today()->toDateString(),
    ])->assertSessionHasNoErrors();

    expect($anterior->refresh()->empresa_id)->toBe($this->empresa->id)
        ->and($anterior->supervisor_asignacion_id)->toBe($supervision->id)
        ->and($sede->refresh()->empresa_id)->toBe($this->empresa->id)
        ->and($supervision->refresh()->empresa_id)->toBe($this->empresa->id);
});

test('la baja cierra los periodos que empezaron y cancela los programados sin borrar el historial', function (): void {
    $vigente = $this->supervisor->asignaciones()->create([
        ...$this->datos, 'fecha_fin' => today()->addDays(2)->toDateString(),
    ]);
    $futura = $this->supervisor->asignaciones()->create([
        ...$this->datos, 'fecha_inicio' => today()->addWeek()->toDateString(),
    ]);
    $store = route('organizacion.empleados.update', $this->supervisor);
    $baja = [...$this->datosEmpleado, 'activo' => '0'];
    $this->actingAs($this->admin)->patch($store, $baja)->assertSessionHasErrors('fecha_salida');
    $this->patch($store, [...$baja, 'fecha_salida' => today()->addDay()->toDateString()])->assertSessionHasErrors('fecha_salida');
    $this->patch($store, [...$baja, 'fecha_salida' => today()->toDateString()])->assertSessionHasNoErrors();

    expect($vigente->refresh()->fecha_fin->toDateString())->toBe(today()->subDay()->toDateString())
        ->and($vigente->activo)->toBeTrue()
        ->and($futura->refresh()->activo)->toBeFalse()
        ->and($this->supervisor->refresh()->activo)->toBeFalse()
        ->and($this->supervisor->asignaciones()->count())->toBe(2);
    $this->get(route('organizacion.organigrama.index'))->assertOk()->assertSee('No hay asignaciones vigentes');

    $this->patch($store, $this->datosEmpleado)->assertSessionHasNoErrors();
    expect(Asignacion::query()->vigentes(today()->toDateString())->count())->toBe(0);
});

test('se rechaza la baja o el cierre de un supervisor mientras existan subordinados en el periodo', function (): void {
    $supervision = $this->supervisor->asignaciones()->create($this->datos);
    $subordinado = $this->empleado->asignaciones()->create([
        ...$this->datos, 'supervisor_asignacion_id' => $supervision->id,
    ]);
    $fecha = today()->toDateString();
    $cerrarSupervisor = route('organizacion.empleados.asignaciones.update', [$this->supervisor, $supervision]);
    $baja = [...$this->datosEmpleado, 'activo' => '0', 'fecha_salida' => $fecha];

    $this->actingAs($this->admin)->patch($cerrarSupervisor, [...$this->datos, 'fecha_fin' => $fecha])
        ->assertSessionHasErrors('fecha_fin');
    $this->patch(route('organizacion.empleados.update', $this->supervisor), $baja)->assertSessionHasErrors('fecha_salida');
    expect($this->supervisor->refresh()->activo)->toBeTrue()
        ->and($supervision->refresh()->fecha_fin)->toBeNull();

    $this->patch(route('organizacion.empleados.asignaciones.update', [$this->empleado, $subordinado]), [
        ...$this->datos, 'supervisor_asignacion_id' => $supervision->id, 'fecha_fin' => today()->subDay()->toDateString(),
    ])->assertSessionHasNoErrors();
    $this->patch(route('organizacion.empleados.update', $this->supervisor), $baja)->assertSessionHasNoErrors();
    expect($subordinado->refresh()->supervisor_asignacion_id)->toBe($supervision->id);
});
