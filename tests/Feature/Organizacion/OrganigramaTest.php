<?php

use App\Models\User;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Marca;

beforeEach(function (): void {
    $this->empresa = Empresa::create(['razon_social' => 'Empresa piloto', 'nit' => '1900000001']);
    $this->area = Area::create(['nombre' => 'Posventa']);
    $this->departamento = $this->area->departamentos()->create(['nombre' => 'Taller']);
    $this->cargo = Cargo::create(['area_id' => $this->area->id, 'nombre' => 'Jefe de taller']);
    $this->persona = Empleado::create([
        'tipo_documento' => 'CC', 'numero_documento' => '123', 'nombres' => 'Ana', 'apellidos' => 'Gómez',
        'correo' => 'privado@example.test',
    ]);
    $this->base = ['empresa_id' => $this->empresa->id, 'cargo_id' => $this->cargo->id, 'fecha_inicio' => today()->toDateString()];
});

test('el organigrama se abre desde Organización y representa cada asignación vigente con su supervisor', function (): void {
    $sede = $this->empresa->sedes()->create([
        'nombre' => 'Sede piloto', 'departamento' => 'Magdalena', 'ciudad' => 'Santa Marta', 'direccion' => 'Calle 20',
    ]);
    $marca = Marca::create(['nombre' => 'Marca del taller']);
    $marcaInactiva = Marca::create(['nombre' => 'Marca desvinculada']);
    $sede->marcas()->attach([$marca->id => ['activo' => true], $marcaInactiva->id => ['activo' => false]]);
    $operario = Cargo::create([
        'area_id' => $this->area->id, 'departamento_id' => $this->departamento->id, 'nombre' => 'Mecánico',
    ]);
    $persona = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '456', 'nombres' => 'Luis', 'apellidos' => 'Mora']);
    $raiz = $this->persona->asignaciones()->create($this->base);
    $subordinado = $persona->asignaciones()->create([
        ...$this->base, 'cargo_id' => $operario->id, 'sede_id' => $sede->id, 'supervisor_asignacion_id' => $raiz->id,
    ]);
    $otroCargo = $persona->asignaciones()->create($this->base);

    $this->actingAs(User::factory()->create())->get(route('organizacion.index'))
        ->assertOk()->assertSee('data-panel-open="organigrama"', false);
    $respuesta = $this->get(route('organizacion.organigrama.index'), ['HX-Request' => 'true'])
        ->assertOk()->assertHeader('X-Panel-Fragment', 'true')->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('Nombre del empleado')->assertDontSee('privado@example.test');
    $datos = $respuesta->viewData('organigrama');
    $nodos = collect($datos['nodos'])->keyBy('id');

    expect($nodos)->toHaveCount(3)
        ->and($nodos[$raiz->id]['estado'])->toBe('sin-supervisor')
        ->and($nodos[$subordinado->id]['supervisor'])->toBe((string) $raiz->id)
        ->and($nodos[$subordinado->id]['departamento'])->toBe((string) $this->departamento->id)
        ->and($nodos[$subordinado->id]['marca'])->toBe([(string) $marca->id])
        ->and($nodos[$otroCargo->id]['sede'])->toBeNull()
        ->and($nodos[$otroCargo->id]['perfil'])->toBe($nodos[$subordinado->id]['perfil']);
    expect($datos['catalogos']['marca'])->toBe([$marca->id => $marca->nombre]);
});

test('las asignaciones futuras, inactivas o terminadas quedan fuera y los ciclos se cortan', function (): void {
    $cargoAnterior = Cargo::create(['area_id' => $this->area->id, 'nombre' => 'Asesor']);
    $pasada = $this->persona->asignaciones()->create([
        ...$this->base, 'cargo_id' => $cargoAnterior->id,
        'fecha_inicio' => today()->subDays(5)->toDateString(), 'fecha_fin' => today()->subDay()->toDateString(),
    ]);
    $inactiva = $this->persona->asignaciones()->create([...$this->base, 'activo' => false]);
    $empresa = Empresa::create(['razon_social' => 'Segunda empresa', 'nit' => '1900000002']);
    $futura = $this->persona->asignaciones()->create([
        ...$this->base, 'empresa_id' => $empresa->id, 'fecha_inicio' => today()->addDay()->toDateString(),
    ]);
    $vigente = $this->persona->asignaciones()->create([...$this->base, 'supervisor_asignacion_id' => $pasada->id]);
    $persona = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '456', 'nombres' => 'Luis', 'apellidos' => 'Mora']);
    $terceraPersona = Empleado::create(['tipo_documento' => 'CC', 'numero_documento' => '789', 'nombres' => 'Eva', 'apellidos' => 'Pérez']);
    $primera = $persona->asignaciones()->create($this->base);
    $segunda = $terceraPersona->asignaciones()->create([...$this->base, 'supervisor_asignacion_id' => $primera->id]);
    $primera->update(['supervisor_asignacion_id' => $segunda->id]);

    $respuesta = $this->actingAs(User::factory()->create())->get(route('organizacion.organigrama.index'))->assertOk();
    $nodos = collect($respuesta->viewData('organigrama')['nodos'])->keyBy('id');

    expect($nodos)->toHaveCount(3)
        ->and($nodos->has($pasada->id))->toBeFalse()
        ->and($nodos->has($inactiva->id))->toBeFalse()
        ->and($nodos->has($futura->id))->toBeFalse()
        ->and($nodos[$vigente->id]['estado'])->toBe('sin-enlace')
        ->and($nodos[$vigente->id]['supervisor'])->toBeNull()
        ->and($nodos[$primera->id]['supervisor'])->toBeNull()
        ->and($nodos[$segunda->id]['supervisor'])->toBe((string) $primera->id);
});

test('el organigrama requiere sesión y muestra un estado vacío', function (): void {
    $ruta = route('organizacion.organigrama.index');
    $this->get($ruta)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get($ruta)->assertOk()->assertSee('No hay asignaciones vigentes');
});
