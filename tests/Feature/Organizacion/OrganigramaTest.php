<?php

use App\Models\User;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Marca;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Support\FechaOperativa;
use Modules\Organizacion\Support\SupervisorResolver;

beforeEach(function (): void {
    $empresa = Empresa::create(['razon_social' => 'Empresa piloto', 'nit' => '1900000001']);
    $area = Area::create(['nombre' => 'Posventa']);
    $cargo = Cargo::create(['area_id' => $area->id, 'nombre' => 'Técnico']);
    $datos = ['empresa_id' => $empresa->id, 'cargo_id' => $cargo->id];
    $this->coordinacion = Puesto::create([...$datos, 'nombre' => 'Coordinación']);
    $this->jefatura = Puesto::create([...$datos, 'nombre' => 'Jefatura', 'puesto_superior_id' => $this->coordinacion->id]);
    $this->tecnico = Puesto::create([...$datos, 'nombre' => 'Técnico 01', 'puesto_superior_id' => $this->jefatura->id]);
    $this->persona = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '123', 'nombres' => 'Ana', 'apellidos' => 'Gómez']);
    $this->suplente = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '456', 'nombres' => 'Luis', 'apellidos' => 'Mora']);
    $this->hoy = FechaOperativa::hoy()->toDateString();
});

test('el organigrama trae puestos vacantes y mantiene el enlace incluso con supervisor provisional', function (): void {
    $this->persona->asignaciones()->create(['puesto_id' => $this->tecnico->id, 'fecha_inicio' => $this->hoy]);
    $this->suplente->asignaciones()->create(['puesto_id' => $this->coordinacion->id, 'fecha_inicio' => $this->hoy]);
    $this->actingAs(lectorOrganizacion('organigrama.view', 'puestos.view'))->get(route('organizacion.index'))
        ->assertOk()->assertSee('data-panel-open="puestos"', false);
    $respuesta = $this->get(route('organizacion.organigrama.index'), ['HX-Request' => 'true'])
        ->assertOk()->assertHeader('X-Panel-Fragment', 'true');
    $nodos = collect($respuesta->viewData('organigrama')['nodos'])->keyBy('id');
    expect($nodos)->toHaveCount(3)
        ->and($nodos[$this->jefatura->id]['ocupacion'])->toBe('vacante')
        ->and($nodos[$this->tecnico->id]['superior'])->toBe((string) $this->jefatura->id)
        ->and($nodos[$this->tecnico->id]['supervision'])->toBe('Luis Mora')
        ->and($nodos[$this->tecnico->id]['perfil'])->toBe(route('organizacion.puestos.show', $this->tecnico));
});

test('entrega las marcas activas por sede sin mezclar el alcance de un puesto de grupo', function (): void {
    $empresa = $this->coordinacion->empresa;
    $otros = Empresa::create(['razon_social' => 'Otra empresa', 'nit' => '1900000002']);
    $ubicacion = ['departamento' => 'Magdalena', 'ciudad' => 'Santa Marta', 'direccion' => 'Calle'];
    $sede = $empresa->sedes()->create(['nombre' => 'Sede A', ...$ubicacion]);
    $otraSede = $otros->sedes()->create(['nombre' => 'Sede B', ...$ubicacion]);
    $hero = Marca::create(['nombre' => 'Hero']);
    $uma = Marca::create(['nombre' => 'UMA']);
    $sede->marcas()->attach($hero, ['activo' => true]);
    $sede->marcas()->attach($uma, ['activo' => false]);
    $otraSede->marcas()->attach($uma, ['activo' => true]);
    $grupo = Puesto::create(['nombre' => 'Gerencia', 'cobertura' => 'grupo', 'cargo_id' => $this->coordinacion->cargo_id]);

    $datos = $this->actingAs(lectorOrganizacion('organigrama.view', 'puestos.view'))->get(route('organizacion.organigrama.index'))->assertOk()->viewData('organigrama');
    $nodo = collect($datos['nodos'])->firstWhere('id', (string) $grupo->id);
    expect($nodo['sedes'])->toEqualCanonicalizing([(string) $sede->id, (string) $otraSede->id])
        ->and($datos['catalogos']['marcasPorSede'][$sede->id])->toBe([(string) $hero->id])
        ->and($datos['catalogos']['marcasPorSede'][$otraSede->id])->toBe([(string) $uma->id]);
});

test('recupera al supervisor directo cuando comienza el reemplazo y omite al propio empleado al ascender', function (): void {
    $this->persona->asignaciones()->create(['puesto_id' => $this->tecnico->id, 'fecha_inicio' => $this->hoy]);
    $this->persona->asignaciones()->create(['puesto_id' => $this->jefatura->id, 'fecha_inicio' => $this->hoy, 'fecha_fin' => $this->hoy]);
    $this->suplente->asignaciones()->create(['puesto_id' => $this->coordinacion->id, 'fecha_inicio' => $this->hoy]);
    $otro = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '789', 'nombres' => 'Eva', 'apellidos' => 'Pérez']);
    $otro->asignaciones()->create(['puesto_id' => $this->jefatura->id, 'fecha_inicio' => FechaOperativa::hoy()->addDay()->toDateString()]);
    $resolver = app(SupervisorResolver::class);
    $antes = $resolver->cargar()->resolver($this->tecnico, $this->persona->id);
    expect($antes['puesto']->id)->toBe($this->coordinacion->id)
        ->and($antes['provisional'])->toBeTrue()
        ->and($antes['nivel'])->toBe(2);

    $this->travel(1)->days();
    $despues = $resolver->cargar()->resolver($this->tecnico, $this->persona->id);
    expect($despues['empleado']->id)->toBe($otro->id)
        ->and($despues['provisional'])->toBeFalse();
});

test('asciende varios niveles y devuelve un resultado vacío cuando no hay ocupante disponible', function (): void {
    $raiz = Puesto::create([
        'empresa_id' => $this->coordinacion->empresa_id, 'cargo_id' => $this->coordinacion->cargo_id, 'nombre' => 'Gerencia',
    ]);
    $this->coordinacion->update(['puesto_superior_id' => $raiz->id]);
    $resolver = app(SupervisorResolver::class);
    expect($resolver->cargar()->resolver($this->tecnico)['empleado'])->toBeNull();
    $this->suplente->asignaciones()->create(['puesto_id' => $raiz->id, 'fecha_inicio' => $this->hoy]);
    expect($resolver->cargar()->resolver($this->tecnico)['nivel'])->toBe(3);
});

test('el organigrama exige sesión y representa la ausencia de puestos', function (): void {
    $ruta = route('organizacion.organigrama.index');
    $this->get($ruta)->assertRedirect(route('login'));
    Puesto::query()->whereKey([$this->tecnico->id])->delete();
    $this->jefatura->delete();
    $this->coordinacion->delete();
    $this->actingAs(lectorOrganizacion('organigrama.view', 'puestos.view'))->get($ruta)->assertOk()->assertSee('No hay puestos registrados');
});
