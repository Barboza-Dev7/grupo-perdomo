<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\ActividadAcceso;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class VerificarAccesoCuenta
{
    public const VERSION_SESION = 'version_acceso_cuenta';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $sesion = $request->session();
        $revocada = $sesion->has($guard->getName()) && config('session.driver') === 'database'
            && DB::table('sesiones_revocadas')
                ->where('huella', hash('sha256', $sesion->getId()))->where('vence_en', '>', now())->exists();
        $usuario = $guard->user();

        if ($revocada || ($usuario instanceof User && ($usuario->accesoBloqueado()
            || (int) $request->session()->get(self::VERSION_SESION, 0) !== (int) $usuario->version_acceso))) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Tu sesión ya no está activa.'], 401)
                : redirect()->route('login');
        }

        $respuesta = $next($request);
        if ($actor = $request->attributes->get('actividad.inicio')) {
            app(ActividadAcceso::class)->registrar('sesion.inicio', 'usuario', $actor,
                actor: $actor, sesion: $sesion->getId());
        }

        return $respuesta;
    }
}
