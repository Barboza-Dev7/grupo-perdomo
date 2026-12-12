<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Support\FechaOperativa;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $this->datosEmpleado = ['tipo_documento' => 'CC', 'numero_documento' => '221', 'nombres' => 'Ana', 'apellidos' => 'Díaz', 'activo' => '1'];
    $this->empleado = Empleado::create($this->datosEmpleado);
});

test('el listado filtra por estado, vínculo y nombre para los administradores', function (): void {
    $cuenta = User::factory()->create(['name' => 'Persona bloqueada', 'acceso_bloqueado_en' => now()]);
    $this->empleado->usuario()->associate($cuenta)->save();
    $ruta = route('control-acceso.usuarios.index');

    $this->actingAs(User::factory()->create())->get($ruta)->assertForbidden();
    $respuesta = $this->actingAs($this->admin)->get($ruta.'?filtro=bloqueados&buscar=persona', ['HX-Request' => 'true'])
        ->assertOk()->assertHeader('X-Panel-Fragment', 'true')->assertSee('Persona bloqueada')->assertSee('Ana Díaz');
    expect(array_column($respuesta->viewData('stats'), 2))->toBe([2, 1, 1, 1]);
    $this->get($ruta)->assertOk()->assertDontSee(route('control-acceso.usuarios.show', $this->admin));
    $this->get($ruta.'?filtro=sin-vincular')->assertOk()->assertDontSee('Persona bloqueada');
});

test('crea y vincula cuentas con el flujo compartido y exige confirmar las excepciones', function (): void {
    $ruta = route('control-acceso.usuarios.store');
    $datos = ['name' => 'Ana Díaz', 'email' => 'ANA@example.test', 'password' => 'Clave de prueba 887!', 'password_confirmation' => 'Clave de prueba 887!'];
    $this->actingAs($this->admin)->post($ruta, $datos)->assertSessionHasErrors('empleado_id');
    $this->post($ruta, $datos + ['empleado_id' => $this->empleado->id])->assertSessionHasNoErrors();
    $cuenta = $this->empleado->refresh()->usuario;
    expect($cuenta->email)->toBe('ana@example.test')->and(Hash::check($datos['password'], $cuenta->password))->toBeTrue();
    expect($cuenta->roles()->exists())->toBeFalse();
    expect($this->empleado->eventosAcceso()->sole()->tipo)->toBe('creada');
    $this->post($ruta, [...$datos, 'email' => 'excepcion@example.test', 'sin_empleado' => '1'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('users', ['email' => 'excepcion@example.test']);
});

test('edita los datos, vincula una cuenta existente y usa el restablecimiento seguro de Laravel', function (): void {
    config(['mail.default' => 'array']);
    Notification::fake();
    $cuenta = User::factory()->create();
    $destino = route('control-acceso.usuarios.show', $cuenta);
    $this->actingAs($this->admin)->patch(route('control-acceso.usuarios.update', $cuenta), [
        'name' => 'Operadora', 'email' => 'operadora@example.test',
    ])->assertRedirect($destino)->assertSessionHasNoErrors();
    $cuenta->refresh();
    expect($cuenta->email_verified_at)->toBeNull();
    $this->patch(route('control-acceso.usuarios.link', $cuenta), ['empleado_id' => $this->empleado->id])->assertSessionHasNoErrors();
    $this->get($destino)->assertOk()->assertSee('Ana Díaz')
        ->assertSee('class="companies-primary user-admin-back" href="'.route('control-acceso.usuarios.index').'"', false)
        ->assertSee('Volver a la lista de usuarios')->assertSee('Autorizaciones')->assertDontSee($cuenta->password);
    $this->post(route('control-acceso.usuarios.reset', $cuenta))->assertSessionHasNoErrors();
    Notification::assertSentTo($cuenta, ResetPassword::class);
    $this->assertDatabaseHas('password_reset_tokens', ['email' => $cuenta->email]);
});

test('bloquear una cuenta revoca sesiones sin cambiar al empleado y protege la cuenta principal', function (): void {
    config(['session.driver' => 'database']);
    $cuenta = User::factory()->create();
    $this->empleado->usuario()->associate($cuenta)->save();
    DB::table('sessions')->insert(['id' => 'sesion-prueba', 'user_id' => $cuenta->id, 'payload' => '', 'last_activity' => time()]);
    $datos = ['motivo_bloqueo' => 'Bloqueo de prueba'];
    $this->actingAs($this->admin)->get(route('control-acceso.usuarios.show', $this->admin))->assertNotFound();
    $this->patch(route('control-acceso.usuarios.block', $this->admin), $datos)->assertNotFound();
    $empleadoSinCuenta = Empleado::create([...$this->datosEmpleado, 'numero_documento' => '222']);
    $this->patch(route('control-acceso.usuarios.update', $this->admin), [
        'name' => 'Cuenta renombrada', 'email' => 'otra@example.test',
    ])->assertNotFound();
    $this->patch(route('control-acceso.usuarios.link', $this->admin), ['empleado_id' => $empleadoSinCuenta->id])->assertNotFound();
    $this->post(route('organizacion.empleados.acceso.link', $empleadoSinCuenta), ['email' => $this->admin->email])
        ->assertSessionHasErrors(['cuenta' => 'La cuenta de administración del sistema no se puede vincular a un empleado.']);
    expect($this->admin->empleado()->exists())->toBeFalse();

    $this->patch(route('control-acceso.usuarios.block', $cuenta), $datos)->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('sessions', ['id' => 'sesion-prueba']);
    expect($cuenta->refresh()->accesoBloqueado())->toBeTrue()
        ->and($cuenta->acceso_bloqueado_por_id)->toBe($this->admin->id)
        ->and($cuenta->motivo_bloqueo)->toBe('Bloqueo de prueba')
        ->and($this->empleado->refresh()->activo)->toBeTrue();

    $this->patch(route('control-acceso.usuarios.enable', $cuenta))->assertSessionHasNoErrors();
    expect($cuenta->refresh()->accesoBloqueado())->toBeFalse();
    $this->empleado->update(['activo' => false]);
    $this->patch(route('control-acceso.usuarios.block', $cuenta), $datos)->assertSessionHasNoErrors();
    $this->patch(route('control-acceso.usuarios.enable', $cuenta))->assertSessionHasErrors('cuenta');
    $this->delete(route('control-acceso.usuarios.show', $cuenta))->assertMethodNotAllowed();
    $this->assertModelExists($cuenta);
});

test('dar de baja al empleado del último administrador tampoco puede bloquear su cuenta', function (): void {
    $this->empleado->usuario()->associate($this->admin)->save();
    $this->actingAs($this->admin)->patch(route('organizacion.empleados.update', $this->empleado), [
        ...$this->datosEmpleado, 'activo' => '0', 'fecha_salida' => FechaOperativa::hoy()->toDateString(),
    ])->assertSessionHasErrors('cuenta');
    expect($this->admin->refresh()->accesoBloqueado())->toBeFalse()->and($this->empleado->refresh()->activo)->toBeTrue();
});
