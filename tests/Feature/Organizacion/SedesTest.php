<?php

use App\Models\User;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Sede;
use Spatie\Permission\Models\Role;

test('un administrador registra y edita sedes con ubicaciones de texto libre', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $empresa = Empresa::create(['razon_social' => 'Empresa piloto', 'nit' => '123456789']);
    $datos = [
        'empresa_id' => $empresa->id,
        'nombre' => 'Taller isla',
        'departamento' => 'San Andrés y Providencia',
        'ciudad' => 'Santa Catalina',
        'direccion' => 'Calle principal 20',
        'telefono' => '+57 001 2345',
        'activo' => '1',
    ];

    $this->actingAs($admin)->get(route('organizacion.sedes.create'))
        ->assertOk()
        ->assertSee('type="text" id="departamento"', false)
        ->assertSee('type="text" id="ciudad"', false);

    $this->post(route('organizacion.sedes.store'), $datos)->assertRedirect(route('organizacion.sedes.index'));

    $sede = Sede::sole();
    expect($sede->empresa->is($empresa))->toBeTrue()
        ->and($sede->departamento)->toBe('San Andrés y Providencia')
        ->and($sede->ciudad)->toBe('Santa Catalina')
        ->and($sede->telefono)->toBe('+57 001 2345');

    $this->get(route('organizacion.empresas.index'))
        ->assertViewHas('empresas', fn ($empresas) => $empresas->first()->sedes_activas_count === 1);

    $this->get(route('organizacion.sedes.edit', $sede))
        ->assertOk()
        ->assertSee($sede->nombre);

    $this->patch(route('organizacion.sedes.update', $sede), [
        ...$datos,
        'direccion' => 'Avenida 30',
        'telefono' => null,
        'activo' => '0',
    ])->assertRedirect(route('organizacion.sedes.index'));

    $this->assertDatabaseHas('sedes', ['id' => $sede->id, 'direccion' => 'Avenida 30', 'telefono' => null, 'activo' => false]);

    $this->get(route('organizacion.empresas.index'))
        ->assertViewHas('empresas', fn ($empresas) => $empresas->first()->sedes_activas_count === 0);

    $this->get(route('organizacion.sedes.index', ['buscar' => 'Catalina', 'estado' => 'inactiva']), ['HX-Request' => 'true'])
        ->assertOk()
        ->assertHeader('X-Panel-Fragment', 'true')
        ->assertSee('Taller isla')
        ->assertSee('Empresa piloto');
});

test('una sede requiere una empresa existente y una ubicación completa', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));

    $this->actingAs($admin)->get(route('organizacion.sedes.create'))
        ->assertOk()
        ->assertSee('primero crea la empresa');

    $this->from(route('organizacion.sedes.create'))->post(route('organizacion.sedes.store'), [
        'empresa_id' => 999999,
        'nombre' => 'Sede de prueba',
        'activo' => '1',
    ])->assertRedirect(route('organizacion.sedes.create'))
        ->assertSessionHasErrors(['empresa_id', 'departamento', 'ciudad', 'direccion']);

    $this->assertDatabaseCount('sedes', 0);
});

test('un usuario sin rol admin puede consultar pero no modificar sedes', function (): void {
    $empresa = Empresa::create(['razon_social' => 'Empresa piloto', 'nit' => '123456789']);
    $datos = [
        'empresa_id' => $empresa->id,
        'nombre' => 'Sede central',
        'departamento' => 'Cundinamarca',
        'ciudad' => 'Bogotá',
        'direccion' => 'Carrera 10',
        'activo' => '1',
    ];
    $sede = Sede::create($datos);

    $this->actingAs(lectorOrganizacion('sedes.view', 'sedes.view_personal'))->get(route('organizacion.sedes.index'))
        ->assertOk()
        ->assertSee('Sede central')
        ->assertDontSee('Nueva sede');

    $this->get(route('organizacion.sedes.create'))->assertForbidden();
    $this->get(route('organizacion.sedes.edit', $sede))->assertForbidden();
    $this->post(route('organizacion.sedes.store'), $datos)->assertForbidden();
    $this->patch(route('organizacion.sedes.update', $sede), $datos)->assertForbidden();
});

test('la ficha individual muestra los datos de la sede y enlaza Personal', function (): void {
    $empresa = Empresa::create(['razon_social' => 'Empresa de la sede', 'nit' => '1900000001']);
    $sede = $empresa->sedes()->create([
        'nombre' => 'Sede individual',
        'departamento' => 'Magdalena',
        'ciudad' => 'Santa Marta',
        'direccion' => 'Calle principal 24',
        'activo' => false,
    ]);

    $this->actingAs(lectorOrganizacion('sedes.view', 'sedes.view_personal'))
        ->get(route('organizacion.sedes.index'))
        ->assertOk()
        ->assertSee(route('organizacion.sedes.show', $sede));

    $this->get(route('organizacion.sedes.show', $sede))
        ->assertOk()
        ->assertSee('Información general')
        ->assertSee('Empresa de la sede')
        ->assertSee('Calle principal 24')
        ->assertSee('Sede inactiva')
        ->assertSee($sede->created_at->format('d/m/Y'))
        ->assertSee('Sin registrar')
        ->assertSee(route('organizacion.sedes.configuracion', $sede))
        ->assertSee(route('organizacion.sedes.personal', $sede));

    $this->get(route('organizacion.sedes.show', $sede), ['HX-Request' => 'true'])
        ->assertOk()
        ->assertHeader('X-Panel-Fragment', 'true')
        ->assertSee('Sede individual')
        ->assertDontSee('class="panel-shell"', false);
});
