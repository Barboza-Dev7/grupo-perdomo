<?php

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Support\FechaOperativa;
use Spatie\Permission\Models\Role;

test('un administrador registra, edita y filtra empleados desde Organización', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $index = route('organizacion.empleados.index');
    $datos = [
        'tipo_documento' => ' cc ',
        'numero_documento' => '001234',
        'nombres' => 'Ana  María',
        'apellidos' => 'Gómez',
        'activo' => '1',
    ];

    $this->actingAs($admin)->get(route('organizacion.index'))
        ->assertOk()->assertSee('data-panel-open="empleados"', false);
    $this->get(route('organizacion.empleados.create'))->assertOk()->assertSee('Nuevo empleado')
        ->assertSee('<select id="tipo_documento"', false)
        ->assertSee('<option value="CC" selected>CC</option>', false)
        ->assertDontSee('<option value="CE"', false);
    $this->post(route('organizacion.empleados.store'), $datos)
        ->assertRedirect($index)->assertSessionHasNoErrors();

    $empleado = Empleado::sole();
    expect($empleado->numero_documento)->toBe('001234')
        ->and($empleado->tipo_documento)->toBe('CC')
        ->and($empleado->nombres)->toBe('Ana María')
        ->and($empleado->telefono)->toBeNull()
        ->and($empleado->correo)->toBeNull();

    $this->get(route('organizacion.empleados.edit', $empleado))
        ->assertOk()->assertSee('Editar empleado');
    $this->patch(route('organizacion.empleados.update', $empleado), [
        ...$datos,
        'telefono' => '3001234567',
        'correo' => 'ana@example.test',
        'activo' => '0',
        'fecha_salida' => FechaOperativa::hoy()->toDateString(),
    ])->assertRedirect($index)->assertSessionHasNoErrors();
    expect($empleado->refresh()->activo)->toBeFalse()
        ->and($empleado->correo)->toBe('ana@example.test')
        ->and($empleado->telefono)->toBe('3001234567');

    $otroEmpleado = Empleado::create([
        ...$datos,
        'tipo_documento' => 'CE',
        'numero_documento' => '009876',
        'nombres' => 'Sofía',
        'activo' => true,
    ]);

    $this->get(route('organizacion.empleados.index', ['buscar' => 'ana gómez', 'estado' => 'inactivo']), ['HX-Request' => 'true'])
        ->assertOk()->assertHeader('X-Panel-Fragment', 'true')
        ->assertSee('001234')->assertDontSee('009876');
    $this->get(route('organizacion.empleados.index', ['buscar' => $otroEmpleado->numero_documento]))
        ->assertOk()->assertSee('Sofía')->assertDontSee('Ana María');
});

test('el documento es único por tipo y número tanto en la aplicación como en la base de datos', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $datos = [
        'tipo_documento' => 'CC',
        'numero_documento' => '012345',
        'nombres' => 'Ana',
        'apellidos' => 'Gómez',
        'activo' => '1',
    ];
    Empleado::create($datos);

    $this->actingAs($admin)->post(route('organizacion.empleados.store'), [...$datos, 'tipo_documento' => 'cc'])
        ->assertSessionHasErrors('numero_documento');
    $this->post(route('organizacion.empleados.store'), [...$datos, 'tipo_documento' => 'CE'])
        ->assertSessionHasErrors('tipo_documento');

    $otroEmpleado = Empleado::create([...$datos, 'tipo_documento' => 'CE']);
    $this->get(route('organizacion.empleados.edit', $otroEmpleado))
        ->assertOk()->assertSee('<option value="CE" selected>', false);
    $this->patch(route('organizacion.empleados.update', $otroEmpleado), [...$datos, 'tipo_documento' => 'CE'])
        ->assertRedirect(route('organizacion.empleados.index'))->assertSessionHasNoErrors();
    $this->patch(route('organizacion.empleados.update', $otroEmpleado), $datos)
        ->assertSessionHasErrors('numero_documento');

    $this->assertDatabaseCount('empleados', 2);
    expect(fn () => Empleado::create($datos))->toThrow(UniqueConstraintViolationException::class);
});

test('solo un administrador modifica empleados y se validan los campos del registro', function (): void {
    $datos = [
        'tipo_documento' => 'CC',
        'numero_documento' => '001234',
        'nombres' => 'Ana',
        'apellidos' => 'Gómez',
        'activo' => '1',
    ];
    $empleado = Empleado::create($datos);
    $this->actingAs(lectorOrganizacion('empleados.view'))->get(route('organizacion.empleados.index'))
        ->assertOk()->assertSee('Ana Gómez')->assertDontSee('Nuevo empleado')->assertDontSee('Editar a Ana Gómez');
    $this->get(route('organizacion.empleados.create'))->assertForbidden();
    $this->get(route('organizacion.empleados.edit', $empleado))->assertForbidden();
    $this->post(route('organizacion.empleados.store'), $datos)->assertForbidden();
    $this->patch(route('organizacion.empleados.update', $empleado), $datos)->assertForbidden();

    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $this->actingAs($admin)->post(route('organizacion.empleados.store'), [
        'tipo_documento' => str_repeat('X', 11),
        'numero_documento' => str_repeat('1', 31),
        'nombres' => ' ',
        'correo' => 'correo inválido',
        'telefono' => str_repeat('1', 21),
        'activo' => '2',
    ])->assertSessionHasErrors(['tipo_documento', 'numero_documento', 'nombres', 'apellidos', 'correo', 'telefono', 'activo']);
    $this->assertDatabaseCount('empleados', 1);
});
