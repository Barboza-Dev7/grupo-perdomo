<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AccesoPorAlcance;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class AutorizarAccion
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_if(! $user || $user->accesoBloqueado(), 403);
        $ruta = $request->route();
        $nombre = $ruta->getName();
        $usuario = $ruta->parameter('usuario');
        if (str_starts_with($nombre, 'control-acceso.usuarios.') && $usuario instanceof User) {
            abort_if($usuario->hasRole('admin', 'web'), 404);
        }

        if ($user->hasRole('admin', 'web')) {
            return $next($request);
        }

        $acceso = app(AccesoPorAlcance::class);
        if ($nombre === 'organizacion.index' || $nombre === 'control-acceso.index') {
            $prefijo = $nombre === 'organizacion.index' ? 'organization.' : 'access.';
            abort_unless(collect($acceso->alcances($user))->keys()->contains(fn ($p) => str_starts_with($p, $prefijo)), 403);

            return $next($request);
        }

        if (str_starts_with($nombre, 'control-acceso.') || str_contains($nombre, '.empleados.acceso.')) {
            $accion = match ($nombre) {
                'control-acceso.sesiones.index' => 'sessions.view',
                'control-acceso.sesiones.revoke' => 'sessions.revoke',
                'control-acceso.sesiones.revoke-all' => 'sessions.revoke_all',
                'control-acceso.actividad.index' => 'activity.view',
                'control-acceso.roles.index','control-acceso.roles.edit' => 'roles.view',
                'control-acceso.autorizaciones.index' => 'authorizations.view',
                'control-acceso.permisos.index' => 'permissions.view',
                'control-acceso.usuarios.index','control-acceso.usuarios.show','organizacion.empleados.acceso.show' => 'users.view',
                'control-acceso.usuarios.create','control-acceso.usuarios.store','organizacion.empleados.acceso.store' => 'users.create',
                'control-acceso.usuarios.update' => 'users.update',
                'control-acceso.usuarios.link','organizacion.empleados.acceso.link' => 'users.link',
                'organizacion.empleados.acceso.destroy' => 'users.unlink',
                'control-acceso.usuarios.block' => 'users.block',
                'control-acceso.usuarios.enable','organizacion.empleados.acceso.reactivate' => 'users.enable',
                'control-acceso.usuarios.reset' => 'users.reset_password',
                default => null,
            };
            abort_unless($accion && $acceso->permite($user, 'access.'.$accion), 403);
            if (! $request->isMethodSafe()) {
                $objetivo = $ruta->parameter('usuario') ?? $ruta->parameter('empleado')?->usuario;
                abort_if($objetivo?->hasRole('admin', 'web'), 403);
                if ($accion === 'users.unlink') {
                    abort_unless($acceso->permite($user, 'access.users.block'), 403);
                }
                if ($accion === 'users.create' && ($request->filled('empleado_id') || $ruta->parameter('empleado'))) {
                    abort_unless($acceso->permite($user, 'access.users.link'), 403);
                }
                if ($nombre === 'organizacion.empleados.acceso.link') {
                    abort_if(User::role('admin', 'web')->whereRaw('lower(email) = ?', [strtolower((string) $request->input('email'))])->exists(), 403);
                }
            }
        } else {
            $partes = explode('.', $nombre);
            $grupo = in_array('asignaciones', $partes, true) || $nombre === 'organizacion.puestos.asignar' ? 'asignaciones'
                : (in_array('departamentos', $partes, true) ? 'departamentos' : $partes[1]);
            $accion = match (end($partes)) {
                'index','show','logo','foto','configuracion' => 'view',
                'asignar','create','store','preview' => 'create',
                'edit','update' => 'update',
                'personal' => 'view_personal',
                default => null,
            };
            abort_if(! $accion, 403);
            if ($nombre === 'organizacion.sedes.configuracion.update') {
                $accion = 'configure';
            }
            if ($grupo === 'empleados' && !$request->isMethodSafe() && $ruta->parameter('empleado')?->usuario?->hasRole('admin','web')) {
                abort(403);
            }
            $sede = $ruta->parameter('sede');
            $empresa = $sede?->empresa_id ?? $ruta->parameter('empresa')?->id;
            if ($nombre === 'organizacion.sedes.store') {
                $empresa = $request->integer('empresa_id');
            }
            if ($nombre === 'organizacion.sedes.create') {
                $mapas = $acceso->alcances($user)['organization.sedes.create'] ?? [];
                abort_unless(collect($mapas)->contains(fn ($mapa) => $mapa === null || in_array(null, $mapa, true)), 403);
            } elseif ($grupo === 'empleados' && $accion === 'view') {
                abort_unless(isset($acceso->alcances($user)['organization.empleados.view']), 403);
                if ($empleado = $ruta->parameter('empleado')) {
                    abort_unless($acceso->empleados($user)->whereKey($empleado->id)->exists(), 403);
                }
            } elseif ($nombre === 'organizacion.empresas.index') {
                abort_unless($acceso->empresas($user, 'organization.empresas.view')->exists() || $acceso->permite($user, 'organization.empresas.view'), 403);
            } elseif ($nombre === 'organizacion.sedes.index') {
                abort_unless(isset($acceso->alcances($user)['organization.sedes.view']), 403);
            } else {
                abort_unless($acceso->permite($user, "organization.$grupo.$accion", $empresa, $sede?->id), 403);
            }
            if ($nombre === 'organizacion.sedes.update' && $request->integer('empresa_id') !== $empresa) {
                abort_unless($acceso->permite($user, 'organization.sedes.update', $request->integer('empresa_id')), 403);
            }
            if ($accion === 'update' && ! $request->isMethodSafe()) {
                $modelo = collect($ruta->parameters())->last();
                $campo = $grupo === 'empresas' ? 'activa' : 'activo';
                if ($modelo instanceof Model && $request->has($campo) && $request->boolean($campo) !== (bool) $modelo->$campo) {
                    $extra = $grupo === 'asignaciones' ? 'cancel' : 'change_status';
                    abort_unless($acceso->permite($user, "organization.$grupo.$extra", $empresa, $sede?->id), 403);
                }
                if ($grupo === 'asignaciones' && $request->input('fecha_fin') !== $modelo->fecha_fin?->toDateString()) {
                    abort_unless($acceso->permite($user, 'organization.asignaciones.finish'), 403);
                }
            }
            if ($grupo === 'asignaciones' && $request->filled('traslado_desde')) {
                abort_unless($acceso->permite($user,'organization.asignaciones.transfer'),403);
            }
        }

        $request->attributes->set('accion_autorizada',$nombre);

        return $next($request);
    }
}
