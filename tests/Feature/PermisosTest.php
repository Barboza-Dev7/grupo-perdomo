<?php

use App\Models\User;
use Database\Seeders\PermisosSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('registra el catálogo de forma repetible conservando los roles y permisos existentes', function (): void {
    $existente = Permission::create(['name' => 'organization.empresas.view', 'guard_name' => 'web']);
    $rol = Role::findOrCreate('consulta', 'web')->givePermissionTo($existente);
    Permission::create(['name' => 'externo.custom.view', 'guard_name' => 'web']);

    $this->seed(PermisosSeeder::class);
    $this->seed(PermisosSeeder::class);

    $this->assertDatabaseCount('permissions', 56);
    expect($existente->refresh()->nombre_visible)->toBe('Consultar empresas');
    expect($rol->refresh()->permissions->modelKeys())->toBe([$existente->id]);
    expect($rol->permissions()->count())->toBe(1);
    $this->assertDatabaseHas('permissions', ['name' => 'access.permissions.view', 'modulo' => 'access', 'grupo' => 'permisos']);
    $this->assertDatabaseHas('permissions', ['name' => 'externo.custom.view', 'modulo' => null]);
});

test('abre el catálogo en su pestaña y limita la consulta a administradores', function (): void {
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $ruta = route('control-acceso.permisos.index');

    $this->get($ruta)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get($ruta)->assertForbidden();

    $this->withoutVite()->actingAs($admin)->get($ruta)
        ->assertOk()->assertSee('data-panel-active="permisos"', false)
        ->assertSee('Todavía no hay permisos registrados en el catálogo.');

    $this->get(route('control-acceso.index'), ['HX-Request' => 'true'])
        ->assertOk()->assertSee('data-panel-open="permisos"', false);
});

test('filtra por módulo, grupo y búsqueda y muestra el detalle con los roles asociados', function (): void {
    $this->seed(PermisosSeeder::class);
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    Role::findOrCreate('soporte_cuentas', 'web')->givePermissionTo('access.users.reset_password');
    $ruta = route('control-acceso.permisos.index');
    $headers = ['HX-Request' => 'true'];

    $respuesta = $this->actingAs($admin)->get($ruta, $headers)->assertOk();
    expect(array_column($respuesta->viewData('stats'), 2))->toBe([55, 2, 15]);

    $this->get($ruta.'?modulo=access&grupo=usuarios&buscar=access.users.reset_password', $headers)
        ->assertOk()->assertHeader('X-Panel-Fragment', 'true')
        ->assertSee('Restablecer contraseñas')->assertSee('soporte_cuentas')
        ->assertSee('Envía al usuario el enlace seguro')->assertDontSee('access.permissions.view')
        ->assertDontSee('organization.empleados.view');

    $this->get($ruta.'?modulo=organization&buscar=empleados', $headers)
        ->assertOk()->assertSee('organization.empleados.view')->assertDontSee('access.users.view');
    $this->get($ruta.'?buscar=%25', $headers)
        ->assertOk()->assertSee('No se encontraron permisos con esos filtros.');
});
