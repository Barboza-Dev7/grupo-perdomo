<?php

namespace Modules\Organizacion\Support;

use App\Models\User;
use App\Support\GestionCuenta;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Organizacion\Models\Empleado;

final class AccesoEmpleado
{
    public function __construct(private readonly GestionCuenta $cuentas) {}

    public function crear(Empleado $empleado, array $datos): User
    {
        return DB::transaction(function () use ($empleado, $datos): User {
            $registro = Empleado::query()->lockForUpdate()->findOrFail($empleado->id);
            $this->validarVinculo($registro);
            $usuario = $this->cuentas->crear($datos + ['name' => $registro->nombreCompleto()]);
            $this->vincularCuenta($registro, $usuario, 'creada');

            return $usuario;
        });
    }

    public function vincularUsuario(Empleado $empleado, User $usuario): void
    {
        DB::transaction(function () use ($empleado, $usuario): void {
            $registro = Empleado::query()->lockForUpdate()->findOrFail($empleado->id);
            $this->validarVinculo($registro);
            $cuenta = User::query()->lockForUpdate()->findOrFail($usuario->id);
            if ($cuenta->empleado()->exists()) {
                throw ValidationException::withMessages(['cuenta' => 'Esta cuenta ya está vinculada a un empleado.']);
            }

            $this->vincularCuenta($registro, $cuenta, 'vinculada');
        });
    }

    public function vincular(Empleado $empleado, string $correo): void
    {
        DB::transaction(function () use ($empleado, $correo): void {
            $registro = Empleado::query()->lockForUpdate()->findOrFail($empleado->id);
            $this->validarVinculo($registro);
            $cuentas = $this->cuentas->porCorreo($correo)->orderBy('id')->limit(2)->lockForUpdate()->get();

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
            $this->cuentas->bloquear($usuario, 'Cuenta desvinculada del empleado.');
            \App\Models\Autorizacion::where('user_id',$usuario->id)->whereNull('revocada_en')
                ->update(['revocada_en'=>now(),'revocada_por'=>Auth::id()]);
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
            if ($this->cuentas->habilitar($usuario)) {
                $this->registrar($registro, $usuario, 'reactivada');
            }
        });
    }

    // Se ejecuta dentro de la misma transacción de la baja, con el empleado bloqueado.
    public function bloquearPorBaja(Empleado $empleado): void
    {
        $usuario = $empleado->usuario()->lockForUpdate()->first();
        if ($usuario !== null && $this->cuentas->bloquear($usuario, 'Baja del empleado.')) {
            $this->registrar($empleado, $usuario, 'bloqueada_por_baja');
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
        if ($usuario->hasRole('admin', 'web')) {
            throw ValidationException::withMessages(['cuenta' => 'La cuenta de administración del sistema no se puede vincular a un empleado.']);
        }

        $empleado->usuario()->associate($usuario);
        $empleado->save();
        $this->registrar($empleado, $usuario, $tipo);
    }

    private function cuentaVinculada(Empleado $empleado): User
    {
        return $empleado->usuario()->lockForUpdate()->first()
            ?? throw ValidationException::withMessages(['cuenta' => 'El empleado no tiene una cuenta vinculada.']);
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
