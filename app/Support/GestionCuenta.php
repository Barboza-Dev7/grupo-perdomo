<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class GestionCuenta
{
    public function porCorreo(string $correo): Builder
    {
        return User::query()->whereRaw('LOWER(email) = ?', [Str::lower($correo)]);
    }

    public function crear(array $datos): User
    {
        if ($this->porCorreo($datos['email'])->exists()) {
            throw $this->correoDuplicado();
        }

        try {
            return User::create([
                'name' => $datos['name'],
                'email' => Str::lower($datos['email']),
                'password' => $datos['password'],
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if (str_contains($exception->getMessage(), 'users_email_unique')) {
                throw $this->correoDuplicado();
            }

            throw $exception;
        }
    }

    public function actualizar(User $usuario, array $datos): void
    {
        try {
            DB::transaction(function () use ($usuario, $datos): void {
                $registro = User::query()->lockForUpdate()->findOrFail($usuario->id);
                $correoAnterior = $registro->email;
                $registro->fill(['name' => $datos['name'], 'email' => Str::lower($datos['email'])]);
                if ($registro->isDirty('email')) {
                    if ($this->porCorreo($registro->email)->whereKeyNot($registro->id)->exists()) {
                        throw $this->correoDuplicado();
                    }

                    Password::deleteToken((clone $registro)->forceFill(['email' => $correoAnterior]));
                    Password::deleteToken($registro);
                    $registro->email_verified_at = null;
                }
                $registro->save();
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (str_contains($exception->getMessage(), 'users_email_unique')) {
                throw $this->correoDuplicado();
            }

            throw $exception;
        }
    }

    public function bloquear(User $usuario, string $motivo): bool
    {
        return DB::transaction(function () use ($usuario, $motivo): bool {
            $registro = User::query()->lockForUpdate()->findOrFail($usuario->id);
            if ($registro->accesoBloqueado()) {
                return false;
            }

            if ($registro->hasRole('admin', 'web')) {
                throw ValidationException::withMessages(['cuenta' => 'La cuenta de administración del sistema está protegida.']);
            }

            $registro->acceso_bloqueado_en = now();
            $registro->acceso_bloqueado_por_id = Auth::id();
            $registro->motivo_bloqueo = $motivo;
            $registro->version_acceso = (int) $registro->version_acceso + 1;
            $registro->setRememberToken(Str::random(60));
            $registro->save();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $registro->id)->delete();
            }

            app(ActividadAcceso::class)->registrar('cuenta.bloqueada', 'usuario', $registro->id);

            return true;
        }, attempts: 3);
    }

    public function habilitar(User $usuario): bool
    {
        return DB::transaction(function () use ($usuario): bool {
            $registro = User::query()->lockForUpdate()->findOrFail($usuario->id);
            if ($registro->empleado()->where('activo', false)->exists()) {
                throw ValidationException::withMessages(['cuenta' => 'Reactiva al empleado antes de habilitar su acceso.']);
            }
            if (! $registro->accesoBloqueado()) {
                return false;
            }

            $registro->acceso_bloqueado_en = null;
            $registro->acceso_bloqueado_por_id = null;
            $registro->motivo_bloqueo = null;
            $registro->save();
            app(ActividadAcceso::class)->registrar('cuenta.habilitada', 'usuario', $registro->id);

            return true;
        });
    }

    private function correoDuplicado(): ValidationException
    {
        return ValidationException::withMessages(['email' => 'Ya existe una cuenta con ese correo.']);
    }
}
