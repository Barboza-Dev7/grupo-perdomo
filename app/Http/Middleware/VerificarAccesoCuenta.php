<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class VerificarAccesoCuenta
{
    public const VERSION_SESION = 'version_acceso_cuenta';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $usuario = $guard->user();

        if ($usuario instanceof User && ($usuario->accesoBloqueado()
            || (int) $request->session()->get(self::VERSION_SESION, 0) !== (int) $usuario->version_acceso)) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Tu sesión ya no está activa.'], 401)
                : redirect()->route('login');
        }

        return $next($request);
    }
}
