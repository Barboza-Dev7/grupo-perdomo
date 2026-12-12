<?php

use App\Http\Middleware\VerificarAccesoCuenta;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Support\FechaOperativa;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('admin', 'web'));
    $this->datos = [
        'tipo_documento' => 'CC', 'numero_documento' => '001', 'nombres' => 'Ana',
        'apellidos' => 'Gómez', 'correo' => 'ana@example.test', 'activo' => '1',
    ];
    $this->empleado = Empleado::create($this->datos);
    $this->otro = Empleado::create([...$this->datos, 'numero_documento' => '002']);
});

test('un administrador crea una cuenta vinculada sin roles y con contraseña protegida', function (): void {
    $acceso = route('organizacion.empleados.acceso.show', $this->empleado);
    $crear = route('organizacion.empleados.acceso.store', $this->empleado);
    $clave = 'Frase de prueba 123!';
    $this->actingAs($this->admin)->get($acceso)->assertOk()->assertSee('Sin cuenta de acceso');
    $this->post($crear, ['email' => 'ana@example.test', 'password' => $clave, 'password_confirmation' => 'distinta'])
        ->assertSessionHasErrors('password');
    $this->post($crear, ['email' => 'ANA@example.test', 'password' => $clave, 'password_confirmation' => $clave])
        ->assertRedirect($acceso)->assertSessionHasNoErrors();

    $usuario = $this->empleado->refresh()->usuario;
    expect($usuario->name)->toBe('Ana Gómez')
        ->and($usuario->email)->toBe('ana@example.test')
        ->and(Hash::check($clave, $usuario->password))->toBeTrue()
        ->and($usuario->roles()->exists())->toBeFalse()
        ->and($usuario->permissions()->exists())->toBeFalse()
        ->and($this->admin->empleado()->exists())->toBeFalse();
    $this->get($acceso)->assertOk()->assertSee('Cuenta creada y vinculada')->assertDontSee($clave);
    expect($this->empleado->eventosAcceso()->sole()->tipo)->toBe('creada');
});

test('la vinculación es única y el historial conserva la cuenta anterior al desvincular', function (): void {
    $cuenta = User::factory()->create(['email' => 'existente@example.test']);
    $ruta = route('organizacion.empleados.acceso.link', $this->empleado);
    $this->actingAs($this->admin)->post($ruta, ['email' => 'EXISTENTE@example.test'])->assertSessionHasNoErrors();
    expect($this->empleado->refresh()->user_id)->toBe($cuenta->id);
    $this->post(route('organizacion.empleados.acceso.link', $this->otro), ['email' => $cuenta->email])->assertSessionHasErrors('email');
    expect(fn () => DB::transaction(fn () => $this->otro->usuario()->associate($cuenta)->save()))
        ->toThrow(UniqueConstraintViolationException::class);

    $this->delete(route('organizacion.empleados.acceso.destroy', $this->empleado))->assertSessionHasNoErrors();
    expect($this->empleado->refresh()->user_id)->toBeNull()
        ->and($cuenta->refresh()->accesoBloqueado())->toBeTrue()
        ->and($this->empleado->eventosAcceso()->orderBy('id')->pluck('tipo')->all())->toBe(['vinculada', 'desvinculada']);
    $cuenta->update(['email' => 'renombrada@example.test']);
    expect($this->empleado->eventosAcceso()->pluck('correo_cuenta')->unique()->values()->all())->toBe(['existente@example.test']);
});

test('la baja bloquea la cuenta y revoca sesiones aun si más tarde se reactiva el acceso', function (): void {
    config(['session.driver' => 'database']);
    $cuenta = User::factory()->create(['remember_token' => 'anterior']);
    $this->empleado->usuario()->associate($cuenta)->save();
    $sesion = ['id' => 'sesion-anterior', 'user_id' => $cuenta->id, 'last_activity' => time(), 'payload' => ''];
    DB::table('sessions')->insert($sesion);
    DB::table('sessions')->insert([...$sesion, 'id' => 'sesion-independiente', 'user_id' => $this->admin->id]);

    $editar = route('organizacion.empleados.update', $this->empleado);
    $habilitar = route('organizacion.empleados.acceso.reactivate', $this->empleado);
    $this->actingAs($this->admin)->patch($editar, [
        ...$this->datos, 'activo' => '0', 'fecha_salida' => FechaOperativa::hoy()->toDateString(),
    ])->assertSessionHasNoErrors();

    expect($cuenta->refresh()->accesoBloqueado())->toBeTrue()
        ->and($cuenta->remember_token)->not->toBe('anterior')
        ->and($cuenta->version_acceso)->toBe(1)
        ->and($this->empleado->refresh()->user_id)->toBe($cuenta->id);
    $this->assertDatabaseMissing('sessions', ['id' => 'sesion-anterior']);
    $this->assertDatabaseHas('sessions', ['id' => 'sesion-independiente']);
    $this->patch($habilitar)->assertSessionHasErrors('cuenta');

    $this->actingAs($cuenta)->get(route('dashboard'))->assertRedirect(route('login'));
    $this->post(route('login'), ['email' => $cuenta->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($this->admin)->patch($editar, $this->datos)->assertSessionHasNoErrors();
    expect($cuenta->refresh()->accesoBloqueado())->toBeTrue();
    $this->patch($habilitar)->assertSessionHasNoErrors();
    expect($cuenta->refresh()->accesoBloqueado())->toBeFalse();

    $this->actingAs($cuenta)->withSession([VerificarAccesoCuenta::VERSION_SESION => 0])
        ->get(route('dashboard'))->assertRedirect(route('login'));
    Auth::forgetGuards();
    $this->post(route('login'), ['email' => $cuenta->email, 'password' => 'password'])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($cuenta);
    $this->get(route('dashboard'))->assertOk();
});

test('solo administradores gestionan el acceso y el empleado inactivo no admite una cuenta nueva', function (): void {
    $lector = User::factory()->create();
    $this->actingAs($lector)->get(route('organizacion.empleados.acceso.show', $this->empleado))->assertForbidden();
    $this->post(route('organizacion.empleados.acceso.link', $this->empleado), ['email' => $lector->email])->assertForbidden();

    $this->empleado->update(['activo' => false]);
    $this->actingAs($this->admin)
        ->post(route('organizacion.empleados.acceso.link', $this->empleado), ['email' => $lector->email])
        ->assertSessionHasErrors('cuenta');
    expect($this->empleado->refresh()->user_id)->toBeNull();
});
