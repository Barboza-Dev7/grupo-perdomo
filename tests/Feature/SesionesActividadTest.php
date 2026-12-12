<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

test('permite cerrar una sesión sin borrar la otra ni exponer credenciales en la pantalla', function () {
    config(['session.driver' => 'database']);
    $admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $usuario = User::factory()->create(['remember_token' => Str::random(60)]);
    $celular = Str::random(40);
    $pc = Str::random(40);
    $tokenAnterior = $usuario->getRememberToken();
    $guard = Auth::guard('web');
    $nombreGuard = $guard->getName();
    $recaller = $guard->getRecallerName();
    $cookieAnterior = $usuario->id.'|'.$tokenAnterior.'|'.$guard->hashPasswordForCookie($usuario->password);
    $payload = base64_encode(json_encode([$nombreGuard => $usuario->id, 'version_acceso_cuenta' => 0], JSON_THROW_ON_ERROR));
    DB::table('sessions')->insert([
        ['id' => $celular, 'user_id' => $usuario->id, 'last_activity' => now()->timestamp, 'payload' => $payload, 'user_agent' => 'Android Chrome'],
        ['id' => $pc, 'user_id' => $usuario->id, 'last_activity' => now()->timestamp, 'payload' => $payload, 'user_agent' => 'Windows Firefox'],
    ]);

    $nuevoNavegador = function (): void {
        Auth::forgetGuards();
        app()->forgetInstance('auth.driver');
        app('session.store')->flush();
    };

    $ruta = route('control-acceso.sesiones.revoke', $usuario);
    $datos = ['sesion' => Crypt::encryptString($celular)];
    $this->actingAs($usuario)->delete($ruta, $datos)->assertForbidden();
    $this->actingAs($admin)->get(route('control-acceso.sesiones.index'))->assertOk()
        ->assertSee('Android · Chrome')->assertSee('Windows · Firefox')
        ->assertDontSee($celular)->assertDontSee($payload);
    $this->delete($ruta, $datos)->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('sessions', ['id' => $celular]);
    $this->assertDatabaseHas('sessions', ['id' => $pc, 'user_id' => $usuario->id]);
    $this->assertDatabaseHas('sesiones_revocadas', ['huella' => hash('sha256', $celular)]);
    $this->assertDatabaseHas('actividad_acceso', ['accion' => 'sesion.revocada', 'actor_id' => $admin->id, 'recurso_id' => $usuario->id]);
    expect($usuario->fresh()->getRememberToken())->not->toBe($tokenAnterior);
    expect($usuario->fresh()->version_acceso)->toBe(0);

    $this->get(route('control-acceso.actividad.index', ['accion' => 'sesion.revocada']))
        ->assertOk()->assertSee('Cerró una sesión de forma remota')->assertSee($admin->name)->assertDontSee($celular);

    $nuevoNavegador();
    $this->withCookie(config('session.cookie'), $pc)->get(route('dashboard'))->assertOk();

    $this->assertDatabaseHas('sessions', ['id' => $pc, 'user_id' => $usuario->id]);

    // Simula que una solicitud concurrente volvió a guardar la fila eliminada.
    DB::table('sessions')->insert(['id' => $celular, 'user_id' => $usuario->id, 'last_activity' => now()->timestamp, 'payload' => $payload]);
    $nuevoNavegador();
    $this->withCookie(config('session.cookie'), $celular)->get(route('dashboard'))->assertRedirect(route('login'));

    $nuevoNavegador();
    $this->withCookie(config('session.cookie'), Str::random(40))->withCookie($recaller, $cookieAnterior)
        ->get(route('dashboard'))->assertRedirect(route('login'));

    $this->actingAs($admin)->withCookie(config('session.cookie'), Str::random(40))
        ->delete(route('control-acceso.sesiones.revoke-all', $usuario))->assertRedirect()->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('sessions', ['id' => $pc]);
    expect($usuario->fresh()->version_acceso)->toBe(1);
    $this->assertDatabaseHas('actividad_acceso', ['accion' => 'sesiones.revocadas', 'actor_id' => $admin->id]);
});

test('registra el inicio con la sesión final y registra la salida sin datos de autenticación', function () {
    config(['session.driver' => 'database']);
    $usuario = User::factory()->create();
    $this->post('/login', ['email' => $usuario->email, 'password' => 'password', 'remember' => true])->assertRedirect();
    $sesion = DB::table('sessions')->where('user_id', $usuario->id)->sole();
    $this->assertDatabaseHas('actividad_acceso', [
        'actor_id' => $usuario->id, 'accion' => 'sesion.inicio', 'sesion_huella' => hash('sha256', $sesion->id),
    ]);
    $this->post('/logout')->assertRedirect();
    $this->assertDatabaseHas('actividad_acceso', ['actor_id' => $usuario->id, 'accion' => 'sesion.salida']);
    $this->actingAs($usuario)->get(route('control-acceso.actividad.index'))->assertForbidden();
});
