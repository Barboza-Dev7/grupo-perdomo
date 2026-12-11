<?php

namespace Modules\Organizacion\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Organizacion\Models\Empleado;

final class AccesoEmpleado
{
    public function crear(Empleado $empleado, array $datos): void
    {
        try {
            DB::transaction(function () use ($empleado, $datos): void {
                $registro = Empleado::query()->lockForUpdate()->findOrFail($empleado->id);
                $this->validarVinculo($registro);

                if ($this->cuentasPorCorreo($datos['email'])->exists()) {
                    throw ValidationException::withMessages(['email' => 'Ya existe una cuenta con ese correo. Usa Vincular usuario existente.']);
                }

                $usuario = User::create([
                    'name' => $registro->nombreCompleto(),
                    'email' => $datos['email'],
                    'password' => $datos['password'],
                ]);

                $this->vincularCuenta($registro, $usuario, 'creada');
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->getMessage(), 'users_email_unique')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['email' => 'Ya existe una cuenta con ese correo. Usa Vincular usuario existente.']);
        }
    }

    public function vincular(Empleado $empleado, string $correo): void
    {
        DB::transaction(function () use ($empleado, $correo): void {
            $registro = Empleado::query()->lockForUpdate()->findOrFail($empleado->id);
            $this->validarVinculo($registro);
            $cuentas = $this->cuentasPorCorreo($correo)->orderBy('id')->limit(2)->lockForUpdate()->get();

            if ($cuentas->count() !== 1) {
                throw ValidationException::withMessages(['email' => 'El correo debe identificar una única cuenta existente.']);
            }

            $usuario = $cuentas->sole();
            if ($usuario->empleado()->exists()) {
                throw ValidationException::withMessages(['email' => 'Esta cuenta ya está vinculada a otro empleado.']);
            }

            $this->vincularCuenta($registro, $usuario, 'vinculada');
        });
    }

    public function desvincular(Empleado $empleado): void
    {
        DB::transaction(function () use ($empleado): void {
            $registro = Empleado::query()->lockForUpdate()->findOrFail($empleado->id);
            $usuario = $this->cuentaVinculada($registro);
            $this->bloquear($usuario);
            $registro->usuario()->dissociate();
            $registro->save();
            $this->registrar($registro, $usuario, 'desvinculada');
        });
    }

    public function reactivar(Empleado $empleado): void
    {
        DB::transaction(function () use ($empleado): void {
            $registro = Empleado::query()->lockForUpdate()->findOrFail($empleado->id);
            if (! $registro->activo) {
                throw ValidationException::withMessages(['cuenta' => 'Reactiva al empleado antes de reactivar su acceso.']);
            }

            $usuario = $this->cuentaVinculada($registro);
            if ($usuario->accesoBloqueado()) {
                $usuario->acceso_bloqueado_en = null;
                $usuario->save();
                $this->registrar($registro, $usuario, 'reactivada');
            }
        });
    }

    // Se ejecuta dentro de la misma transacción de la baja, con el empleado bloqueado.
    public function bloquearPorBaja(Empleado $empleado): void
    {
        $usuario = $empleado->usuario()->lockForUpdate()->first();
        if ($usuario !== null && ! $usuario->accesoBloqueado()) {
            $this->bloquear($usuario);
            $this->registrar($empleado, $usuario, 'bloqueada_por_baja');
        }
    }

    private function bloquear(User $usuario): void
    {
        $usuario->acceso_bloqueado_en ??= now();
        $usuario->version_acceso = (int) $usuario->version_acceso + 1;
        $usuario->setRememberToken(Str::random(60));
        $usuario->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $usuario->id)->delete();
        }
    }

    private function validarVinculo(Empleado $empleado): void
    {
        if (! $empleado->activo || $empleado->user_id !== null) {
            throw ValidationException::withMessages(['cuenta' => 'El empleado debe estar activo y sin una cuenta vinculada.']);
        }
    }

    private function vincularCuenta(Empleado $empleado, User $usuario, string $tipo): void
    {
        $empleado->usuario()->associate($usuario);
        $empleado->save();
        $this->registrar($empleado, $usuario, $tipo);
    }

    private function cuentaVinculada(Empleado $empleado): User
    {
        return $empleado->usuario()->lockForUpdate()->first()
            ?? throw ValidationException::withMessages(['cuenta' => 'El empleado no tiene una cuenta vinculada.']);
    }

    private function cuentasPorCorreo(string $correo): Builder
    {
        return User::query()->whereRaw('LOWER(email) = ?', [$correo]);
    }

    private function registrar(Empleado $empleado, User $usuario, string $tipo): void
    {
        $empleado->eventosAcceso()->create([
            'user_id' => $usuario->id,
            'autor_id' => Auth::id(),
            'tipo' => $tipo,
            'nombre_cuenta' => $usuario->name,
            'correo_cuenta' => $usuario->email,
            'created_at' => now(),
        ]);
    }
}
