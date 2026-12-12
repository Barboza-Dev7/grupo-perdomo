<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SesionesAcceso
{
    public function disponible(): bool
    {
        return config('session.driver') === 'database'
            && DB::connection(config('session.connection')) === DB::connection();
    }

    public function vigentes(): Builder
    {
        return DB::table(config('session.table').' as sesiones')
            ->join('users', 'users.id', '=', 'sesiones.user_id')
            ->whereNull('users.acceso_bloqueado_en')
            ->where('sesiones.last_activity', '>', now()->subMinutes(config('session.lifetime'))->timestamp);
    }

    public function revocar(User $usuario, ?string $sesion): bool
    {
        abort_unless($this->disponible(), 404);
        $actual = request()->session()->getId();
        if ($sesion === $actual || ($sesion === null && auth()->id() === $usuario->id)) {
            throw ValidationException::withMessages(['sesion' => 'Usa Cerrar sesión para salir de tu sesión actual.']);
        }

        return DB::transaction(function () use ($usuario, $sesion): bool {
            $usuario = User::lockForUpdate()->findOrFail($usuario->id);
            $tabla = DB::table(config('session.table'))->where('user_id', $usuario->id);
            if ($sesion !== null) {
                $tabla->where('id', $sesion)->where('last_activity', '>', now()->subMinutes(config('session.lifetime'))->timestamp);
                if (! $tabla->lockForUpdate()->first(['id'])) {
                    return false;
                }

                DB::table('sesiones_revocadas')->upsert([
                    'huella' => hash('sha256', $sesion),
                    'vence_en' => now()->addMinutes(max(1, config('session.lifetime'))),
                ], ['huella'], ['vence_en']);
            } else {
                $usuario->version_acceso = (int) $usuario->version_acceso + 1;
            }

            // Laravel comparte el token de Recordarme entre los dispositivos de una cuenta.
            $usuario->setRememberToken(Str::random(60));
            $usuario->save();
            $cantidad = $tabla->delete();

            app(ActividadAcceso::class)->registrar($sesion === null ? 'sesiones.revocadas' : 'sesion.revocada',
                'usuario', $usuario->id, ['Sesiones eliminadas' => $cantidad], sesion: $sesion);

            return true;
        }, attempts: 3);
    }
}
