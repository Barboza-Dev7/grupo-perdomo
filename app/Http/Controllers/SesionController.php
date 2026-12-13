<?php

namespace App\Http\Controllers;

use App\Http\Responses\PanelPage;
use App\Models\User;
use App\Support\SesionesAcceso;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class SesionController
{
    public function index(Request $request, SesionesAcceso $servicio)
    {
        $disponible = $servicio->disponible();
        $buscar = $request->string('buscar')->trim()->limit(100, '')->value();
        $sesiones = null;
        $inicios = collect();
        $stats = [];
        if ($disponible) {
            $base = $servicio->vigentes();
            $stats = [
                ['monitor', 'Sesiones vigentes', (clone $base)->count()],
                ['organization', 'Usuarios con sesión vigente', (clone $base)->distinct()->count('sesiones.user_id')],
            ];
            $sesiones = $base->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereLike('users.name', '%'.$buscar.'%')->orWhereLike('users.email', '%'.$buscar.'%')))
                ->orderByDesc('sesiones.last_activity')->orderBy('sesiones.id')
                ->paginate(20, ['sesiones.id', 'sesiones.user_id', 'users.name', 'sesiones.ip_address', 'sesiones.user_agent', 'sesiones.last_activity'])
                ->withQueryString();
            $inicios = DB::table('actividad_acceso')->where('accion', 'sesion.inicio')
                ->whereIn('sesion_huella', $sesiones->getCollection()->map(fn ($s) => hash('sha256', $s->id)))
                ->selectRaw('sesion_huella, min(created_at) as inicio')->groupBy('sesion_huella')->pluck('inicio', 'sesion_huella');
        }

        return PanelPage::render($request, 'control-acceso.sesiones.index', 'control-acceso.sesiones.content',
            compact('disponible', 'buscar', 'sesiones', 'inicios', 'stats'));
    }

    public function revoke(Request $request, User $usuario, SesionesAcceso $servicio)
    {
        $datos = $request->validate(['sesion' => ['required', 'string', 'max:1024']]);
        try {
            $id = Crypt::decryptString($datos['sesion']);
        } catch (DecryptException) {
            abort(404);
        }

        return back()->with('status', $servicio->revocar($usuario, $id) ? 'Sesión cerrada.' : 'La sesión ya no está vigente.');
    }

    public function revokeAll(User $usuario, SesionesAcceso $servicio)
    {
        $servicio->revocar($usuario, null);

        return back()->with('status', 'Se cerraron las sesiones de la cuenta.');
    }
}
