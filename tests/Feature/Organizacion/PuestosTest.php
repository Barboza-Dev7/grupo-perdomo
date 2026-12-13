<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Support\FechaOperativa;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $this->empresa = Empresa::create(['razon_social' => 'Empresa piloto', 'nit' => '1900000001']);
    $this->otra = Empresa::create(['razon_social' => 'Segunda empresa', 'nit' => '1900000002']);
    $this->area = Area::create(['nombre' => 'Posventa']);
    $this->cargo = Cargo::create(['area_id' => $this->area->id, 'nombre' => 'Mecánico']);
    $this->datos = ['empresa_id' => $this->empresa->id, 'cargo_id' => $this->cargo->id, 'nombre' => 'Mecánico', 'activo' => '1'];
});

test('crea plazas corporativas vacantes, muestra su detalle y bloquea duplicados', function (): void {
    $this->actingAs($this->admin)->get(route('organizacion.puestos.create'))->assertOk()->assertSee('Cantidad de puestos');
    $ruta = route('organizacion.puestos.store');
    $this->post($ruta, [...$this->datos, 'cantidad' => '1'])->assertRedirect(route('organizacion.puestos.index'))->assertSessionHasNoErrors();
    $puesto = Puesto::sole();
    expect($puesto->nombre)->toBe('Mecánico')->and($puesto->sede_id)->toBeNull()->and($puesto->asignaciones()->count())->toBe(0);
    $this->get(route('organizacion.puestos.show', [$puesto, 'seccion' => 'ocupacion']))->assertOk()->assertSee('Vacante');
    $this->get(route('organizacion.puestos.index', ['estado' => 'vacante', 'empresa' => $this->empresa->id]))
        ->assertOk()->assertSee('Mecánico');
    $this->post($ruta, [...$this->datos, 'nombre' => 'MECÁNICO'])->assertSessionHasErrors('nombre');
});

test('vista previa y alta masiva respetan los puestos existentes y el ámbito de la sede', function (): void {
    $sede = $this->empresa->sedes()->create(['nombre' => 'Sede piloto', 'departamento' => 'Magdalena', 'ciudad' => 'Santa Marta', 'direccion' => 'Calle 20']);
    $ruta = route('organizacion.puestos.store');
    $this->actingAs($this->admin)->post($ruta, [...$this->datos, 'empresa_id' => $this->otra->id, 'sede_id' => $sede->id])->assertSessionHasErrors('sede_id');
    $this->post($ruta, [...$this->datos, 'sede_id' => $sede->id])->assertSessionHasErrors('cargo_id');

    $sede->areas()->attach($this->area, ['activo' => true]);
    Puesto::create([...$this->datos, 'sede_id' => $sede->id, 'nombre' => 'Mecánico 01']);
    $lote = [...$this->datos, 'sede_id' => $sede->id, 'cantidad' => 3];
    $nombres = ['Mecánico 02', 'Mecánico 03', 'Mecánico 04'];
    $this->postJson(route('organizacion.puestos.preview'), $lote)->assertOk()->assertJson(['nombres' => $nombres]);
    $this->post($ruta, $lote)->assertSessionHasErrors('cantidad');
    $this->post($ruta, [...$lote, 'nombres_confirmados' => json_encode($nombres)])->assertSessionHasNoErrors();
    expect($sede->puestos()->count())->toBe(4);
    $this->get(route('organizacion.sedes.personal', $sede))->assertOk()->assertSee('Mecánico 04')->assertSee('Puestos vacantes');
});

test('protege la jerarquía y registra cada reorganización en el historial', function (): void {
    $raiz = Puesto::create([...$this->datos, 'nombre' => 'Jefatura']);
    $hijo = Puesto::create([...$this->datos, 'puesto_superior_id' => $raiz->id]);
    $ruta = route('organizacion.puestos.update', $raiz);
    $this->actingAs($this->admin)->patch($ruta, [...$this->datos, 'nombre' => 'Jefatura', 'puesto_superior_id' => $raiz->id])
        ->assertSessionHasErrors('puesto_superior_id');
    $this->patch($ruta, [...$this->datos, 'nombre' => 'Jefatura', 'puesto_superior_id' => $hijo->id])
        ->assertSessionHasErrors('puesto_superior_id');
    $this->patch($ruta, [...$this->datos, 'nombre' => 'Jefatura', 'activo' => '0'])->assertSessionHasErrors('activo');
    $this->patch(route('organizacion.puestos.update', $hijo), [...$this->datos, 'puesto_superior_id' => null])->assertSessionHasNoErrors();
    $evento = $hijo->eventos()->sole();
    expect($evento->datos['antes']['puesto_superior_id'])->toBe($raiz->id)
        ->and($evento->datos['despues']['puesto_superior_id'])->toBeNull();
    $this->get(route('organizacion.puestos.show', [$hijo, 'seccion' => 'historial']))->assertOk()->assertSee('Superior anterior')->assertSee('Jefatura');
});

test('protege plazas ocupadas y conserva las autorizaciones de Organización', function (): void {
    $puesto = Puesto::create($this->datos);
    $empleado = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '123', 'nombres' => 'Ana', 'apellidos' => 'Gómez']);
    $empleado->asignaciones()->create(['puesto_id' => $puesto->id, 'fecha_inicio' => FechaOperativa::hoy()->addDay()->toDateString()]);
    $ruta = route('organizacion.puestos.update', $puesto);
    $this->actingAs($this->admin)->patch($ruta, [...$this->datos, 'activo' => '0'])->assertSessionHasErrors('activo');
    $this->patch($ruta, [...$this->datos, 'empresa_id' => $this->otra->id])->assertSessionHasErrors('empresa_id');
    $this->actingAs(lectorOrganizacion('puestos.view'))->get(route('organizacion.puestos.index'))->assertOk()->assertSee('Mecánico')->assertDontSee('Nuevo puesto');
    $this->patch($ruta, $this->datos)->assertForbidden();
});

test('un puesto cubre varias empresas y sedes con una sola ocupación y supervisa entre empresas', function (): void {
    $tercera = Empresa::create(['razon_social' => 'Tercera empresa', 'nit' => '1900000003']);
    $fuera = Empresa::create(['razon_social' => 'Empresa sin cobertura', 'nit' => '1900000004']);
    $ubicacion = ['departamento' => 'Magdalena', 'ciudad' => 'Santa Marta', 'direccion' => 'Calle 20'];
    $sede = $this->otra->sedes()->create(['nombre' => 'Sede cubierta', ...$ubicacion]);
    $otraSede = $this->otra->sedes()->create(['nombre' => 'Sede excluida', ...$ubicacion]);
    $sede->areas()->attach($this->area, ['activo' => true]);

    $datos = [...$this->datos, 'nombre' => 'Coordinación regional', 'empresa_id' => null, 'cobertura' => 'empresas',
        'empresas_cobertura' => [$this->empresa->id, $this->otra->id, $tercera->id], 'sedes_cobertura' => [$sede->id]];
    $this->actingAs($this->admin)->post(route('organizacion.puestos.store'), $datos)->assertSessionHasNoErrors();
    $coordinacion = Puesto::sole();
    expect($coordinacion->empresa_id)->toBeNull()
        ->and($coordinacion->empresasCobertura()->count())->toBe(3)
        ->and($coordinacion->sedesCobertura()->sole()->id)->toBe($sede->id);

    $persona = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '98231', 'nombres' => 'Ana', 'apellidos' => 'Gómez']);
    $this->get(route('organizacion.empleados.asignaciones.create', [$persona, 'puesto' => $coordinacion->id]), ['HX-Target' => 'asignacion-panel'])
        ->assertOk()->assertSee('Coordinación regional');
    $this->post(route('organizacion.empleados.asignaciones.store', $persona), [
        'puesto_id' => $coordinacion->id, 'fecha_inicio' => FechaOperativa::hoy()->toDateString(), 'principal' => '1', 'temporal' => '0',
    ])->assertSessionHasNoErrors();
    expect($persona->asignaciones()->count())->toBe(1);

    $jefatura = [...$this->datos, 'nombre' => 'Jefatura de taller', 'empresa_id' => $this->otra->id, 'sede_id' => $sede->id, 'puesto_superior_id' => $coordinacion->id];
    $this->post(route('organizacion.puestos.store'), $jefatura)->assertSessionHasNoErrors();
    $jefe = Puesto::where('nombre', 'Jefatura de taller')->sole();
    $this->get(route('organizacion.puestos.show', [$jefe, 'seccion' => 'jerarquia']))->assertOk()->assertSee('Ana Gómez');
    $this->get(route('organizacion.puestos.show', $coordinacion))->assertOk()->assertSee('Sede cubierta')->assertSee('Tercera empresa');

    $this->get(route('organizacion.puestos.index', ['sede' => $sede->id]))->assertOk()->assertSee('Coordinación regional');
    $this->get(route('organizacion.puestos.index', ['sede' => $otraSede->id]))->assertOk()->assertDontSee('Coordinación regional');
    $this->get(route('organizacion.asignaciones.index', ['empresa' => $tercera->id]))->assertOk()->assertSee('Coordinación regional');
    $this->get(route('organizacion.puestos.index', ['empresa' => $fuera->id]))->assertOk()->assertDontSee('Coordinación regional');

    $nodos = collect($this->get(route('organizacion.organigrama.index'))->assertOk()->viewData('organigrama')['nodos'])->keyBy('id');
    expect($nodos)->toHaveCount(2)
        ->and($nodos[$coordinacion->id]['empresas'])->toEqualCanonicalizing(array_map('strval', [$this->empresa->id, $this->otra->id, $tercera->id]))
        ->and($nodos[$coordinacion->id]['sedes'])->toBe([(string) $sede->id])
        ->and($nodos[$jefe->id]['superior'])->toBe((string) $coordinacion->id);

    $ruta = route('organizacion.puestos.update', $coordinacion);
    $this->patch($ruta, [...$datos, 'sedes_cobertura' => [$otraSede->id]])->assertSessionHasErrors('cobertura');
    $this->post(route('organizacion.puestos.store'), [...$jefatura, 'nombre' => 'Jefatura corporativa', 'sede_id' => null])
        ->assertSessionHasErrors('puesto_superior_id');
    $this->patch($ruta, [...$datos, 'empresas_cobertura' => [$this->empresa->id, $this->otra->id, $fuera->id]])
        ->assertSessionHasNoErrors();
    expect($coordinacion->asignaciones()->sole()->empleado_id)->toBe($persona->id);
});

test('la cobertura de grupo incorpora empresas futuras y valida el alcance seleccionado', function (): void {
    $ruta = route('organizacion.puestos.store');
    $this->actingAs($this->admin)->post($ruta, [...$this->datos, 'cobertura' => 'empresas', 'empresas_cobertura' => [$this->empresa->id]])
        ->assertSessionHasErrors('empresas_cobertura');
    $sede = $this->otra->sedes()->create(['nombre' => 'Sucursal', 'departamento' => 'Magdalena', 'ciudad' => 'Santa Marta', 'direccion' => 'Calle 20']);
    $this->post($ruta, [...$this->datos, 'cobertura' => 'empresa', 'sedes_cobertura' => [$sede->id]])
        ->assertSessionHasErrors('sedes_cobertura');

    $this->post($ruta, [...$this->datos, 'nombre' => 'Dirección del grupo', 'empresa_id' => null, 'cobertura' => 'grupo'])
        ->assertSessionHasNoErrors();
    $empresaNueva = Empresa::create(['razon_social' => 'Empresa incorporada', 'nit' => '1900000005']);
    $sedeNueva = $empresaNueva->sedes()->create(['nombre' => 'Nueva sede', 'departamento' => 'Magdalena', 'ciudad' => 'Santa Marta', 'direccion' => 'Calle 30']);
    $grupo = Puesto::sole();
    expect($grupo->empresa_id)->toBeNull()->and($grupo->empresasCobertura()->count())->toBe(0);
    $this->get(route('organizacion.puestos.index', ['sede' => $sedeNueva->id]))->assertOk()->assertSee($grupo->nombre);
    $this->post($ruta, [...$this->datos, 'empresa_id' => $empresaNueva->id, 'puesto_superior_id' => $grupo->id])
        ->assertSessionHasNoErrors();
    $this->get(route('organizacion.puestos.show', $grupo))->assertOk()->assertSee('Todas las empresas actuales y futuras');

    $organigrama = $this->get(route('organizacion.organigrama.index'))->assertOk()->viewData('organigrama');
    $nodoGrupo = collect($organigrama['nodos'])->firstWhere('id', (string) $grupo->id);
    expect($nodoGrupo['sedes'])->toBe([(string) $sedeNueva->id, (string) $sede->id]);
});

test('la sede base limita la cobertura por defecto y permite ampliarla expresamente', function (): void {
    $ubicacion = ['departamento' => 'Magdalena', 'ciudad' => 'Santa Marta', 'direccion' => 'Calle'];
    $sede = $this->empresa->sedes()->create(['nombre' => 'Sede base', ...$ubicacion]);
    $otra = $this->empresa->sedes()->create(['nombre' => 'Otra sede', ...$ubicacion]);
    $sede->areas()->attach($this->area, ['activo' => true]);
    $datos = [...$this->datos, 'sede_id' => $sede->id, 'cobertura' => 'empresa'];
    $this->actingAs($this->admin)->post(route('organizacion.puestos.store'), $datos)->assertSessionHasNoErrors();
    $puesto = Puesto::sole();
    expect(Puesto::query()->cubreSede($sede)->whereKey($puesto->id)->exists())->toBeTrue()
        ->and(Puesto::query()->cubreSede($otra)->whereKey($puesto->id)->exists())->toBeFalse();

    $this->patch(route('organizacion.puestos.update', $puesto), [...$datos, 'toda_empresa' => '1'])->assertSessionHasNoErrors();
    expect(Puesto::query()->cubreSede($otra)->whereKey($puesto->id)->exists())->toBeTrue();
});

test('una sede con puestos queda vinculada a su empresa', function (): void {
    $datosSede = ['nombre' => 'Sede piloto', 'departamento' => 'Magdalena', 'ciudad' => 'Santa Marta', 'direccion' => 'Calle 20', 'activo' => '1'];
    $sede = $this->empresa->sedes()->create($datosSede);
    Puesto::create([...$this->datos, 'sede_id' => $sede->id]);
    $this->actingAs($this->admin)->patch(route('organizacion.sedes.update', $sede), [...$datosSede, 'empresa_id' => $this->otra->id])
        ->assertSessionHasErrors('empresa_id');
    if (DB::getDriverName() === 'pgsql') {
        expect(fn () => DB::transaction(fn () => $sede->update(['empresa_id' => $this->otra->id])))
            ->toThrow(QueryException::class, 'puestos_sede_empresa_foreign');
    }
});
