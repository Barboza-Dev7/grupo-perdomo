<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('solo los administradores ven y pueden abrir Control de acceso', function (): void {
    $ruta = route('control-acceso.index');

    $this->get($ruta)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertOk()->assertDontSee('data-panel-open="control-acceso"', false);
    $this->get($ruta)->assertForbidden();
    $this->get($ruta, ['HX-Request' => 'true'])->assertForbidden();

    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()->assertSee('data-panel-open="control-acceso"', false);
    $this->get($ruta)->assertOk()->assertSee('Administración de seguridad')->assertSee('Registro de actividad');
});

test('la portada se sirve como fragmento y muestra los indicadores de acceso existentes', function (): void {
    config(['session.driver' => 'database', 'session.lifetime' => 120]);
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    User::factory()->create();
    Permission::findOrCreate('ejemplo', 'web');
    $ahora = now()->timestamp;
    DB::table('sessions')->insert([
        ['id' => 'vigente', 'user_id' => $admin->id, 'last_activity' => $ahora, 'payload' => ''],
        ['id' => 'anonima', 'user_id' => null, 'last_activity' => $ahora, 'payload' => ''],
        ['id' => 'vencida', 'user_id' => $admin->id, 'last_activity' => $ahora - 7201, 'payload' => ''],
    ]);

    $respuesta = $this->actingAs($admin)->get(route('control-acceso.index'), ['HX-Request' => 'true'])
        ->assertOk()->assertHeader('X-Panel-Fragment', 'true')->assertDontSee('<html', false);

    expect(array_column($respuesta->viewData('stats'), 2))->toBe([2, 1, 1, 1]);
});
