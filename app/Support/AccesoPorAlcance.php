<?php

namespace App\Support;

use App\Models\Autorizacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Sede;
use Modules\Organizacion\Support\CoberturaPuesto;
use Modules\Organizacion\Support\FechaOperativa;

final class AccesoPorAlcance
{
    public static function nivelMinimo(string $permiso): int
    {
        return match ($permiso) {
            'organization.sedes.view', 'organization.sedes.update', 'organization.sedes.change_status',
            'organization.sedes.configure', 'organization.sedes.view_personal', 'organization.empleados.view' => 1,
            'organization.empresas.view', 'organization.empresas.update', 'organization.empresas.change_status',
            'organization.sedes.create' => 2,
            default => 3,
        };
    }

    public function empleados(User $user): Builder
    {
        $query = Empleado::query();
        if ($this->permite($user, 'organization.empleados.view')) {
            return $query;
        }

        $mapas = $this->alcances($user)['organization.empleados.view'] ?? [];
        $ubicaciones = [];
        foreach ($mapas as $mapa) {
            foreach ($mapa as $empresa => $sedes) {
                if (array_key_exists($empresa, $ubicaciones) && $ubicaciones[$empresa] === null) {
                    continue;
                }
                $ubicaciones[$empresa] = $sedes === null ? null : array_unique([...($ubicaciones[$empresa] ?? []), ...$sedes]);
            }
        }
        $hoy = FechaOperativa::hoy()->toDateString();

        return $query->where('activo', true)->whereHas('asignaciones', fn (Builder $asignaciones) => $asignaciones
            ->vigentes($hoy)->whereHas('puesto', fn (Builder $puestos) => $puestos->habilitados()
            ->where(function (Builder $cobertura) use ($ubicaciones): void {
                $cobertura->whereRaw('1 = 0');
                foreach ($ubicaciones as $empresa => $sedes) {
                    $cobertura->orWhere(fn (Builder $rama) => $sedes === null
                        ? $rama->cubreEmpresa($empresa) : $rama->cubreSedes($empresa, $sedes));
                }
            })));
    }

    public function permite(User $user, string $permiso, ?int $empresa = null, ?int $sede = null): bool
    {
        if ($user->accesoBloqueado()) {
            return false;
        }
        if ($user->hasRole('admin', 'web')) {
            return true;
        }

        foreach ($this->alcances($user)[$permiso] ?? [] as $mapa) {
            if (app(CoberturaPuesto::class)->contiene($mapa, $empresa === null ? null : [$empresa => $sede === null ? null : [$sede]])) {
                return true;
            }
        }

        return false;
    }

    public function empresas(User $user, string $permiso): Builder
    {
        $query = Empresa::query();
        if ($this->permite($user, $permiso)) {
            return $query;
        }
        $ids = [];
        foreach ($this->alcances($user)[$permiso] ?? [] as $mapa) {
            foreach ($mapa as $empresa => $sedes) {
                if ($sedes === null) {
                    $ids[] = $empresa;
                }
            }
        }

        return $query->whereKey(array_unique($ids));
    }

    public function sedes(User $user, string $permiso): Builder
    {
        $query = Sede::query();
        if ($this->permite($user, $permiso)) {
            return $query;
        }
        $mapas = $this->alcances($user)[$permiso] ?? [];

        return $query->where(function ($q) use ($mapas) {
            $q->whereRaw('1 = 0');
            foreach ($mapas as $mapa) {
                foreach ($mapa as $empresa => $sedes) {
                    $q->orWhere(fn ($rama) => $rama->where('empresa_id', $empresa)
                        ->when($sedes !== null, fn ($rama) => $rama->whereIn('id', $sedes)));
                }
            }
        });
    }

    public function alcances(User $user): array
    {
        $cache = 'alcances.usuario.'.$user->id;
        if ($user->accesoBloqueado()) {
            return [];
        }
        if (request()->attributes->has($cache)) {
            return request()->attributes->get($cache);
        }
        $hoy = FechaOperativa::hoy()->toDateString();
        $filas = Autorizacion::query()->where('user_id', $user->id)->whereNull('revocada_en')
            ->where('inicio', '<=', $hoy)->where(fn ($q) => $q->whereNull('fin')->orWhere('fin', '>=', $hoy))
            ->whereHas('rol', fn ($q) => $q->where('activo', true)->where('guard_name', 'web')->where('name', '!=', 'admin'))
            ->where(fn ($q) => $q->whereNull('empresa_id')->orWhereHas('empresa', fn ($q) => $q->where('activa', true)))
            ->where(fn ($q) => $q->whereNull('sede_id')->orWhereHas('sede', fn ($q) => $q->where('activo', true)->whereColumn('sedes.empresa_id', 'autorizaciones_acceso.empresa_id')))
            ->where(fn ($q) => $q->whereNull('asignacion_id')->orWhereHas('asignacion', fn ($a) => $a
                ->whereHas('empleado', fn ($e) => $e->where('activo', true)->where('user_id', $user->id))
                ->whereExists(fn ($periodo) => $periodo->selectRaw('1')->from('asignaciones as periodo')
                    ->whereColumn('periodo.empleado_id', 'asignaciones.empleado_id')
                    ->whereColumn('periodo.puesto_id', 'asignaciones.puesto_id')
                    ->whereColumn('periodo.fecha_inicio', '>=', 'asignaciones.fecha_inicio')
                    ->where('periodo.activo', true)->where('periodo.fecha_inicio', '<=', $hoy)
                    ->where(fn ($fin) => $fin->whereNull('periodo.fecha_fin')->orWhere('periodo.fecha_fin', '>=', $hoy))
                    ->where(fn ($familia) => $familia->whereColumn('periodo.id', 'asignaciones.id')
                        ->orWhereRaw('periodo.continuidad_acceso_id = COALESCE(asignaciones.continuidad_acceso_id, asignaciones.id)')))
                ->whereColumn('asignaciones.puesto_id', 'autorizaciones_acceso.puesto_id')
                ->whereHas('puesto', fn ($p) => $p->habilitados()->whereColumn('puestos.cargo_id', 'autorizaciones_acceso.cargo_id')
                    ->whereExists(fn ($v) => $v->selectRaw('1')->from('cargo_rol')->whereColumn('cargo_rol.cargo_id', 'puestos.cargo_id')
                        ->whereColumn('cargo_rol.role_id', 'autorizaciones_acceso.role_id')))))
            ->with(['rol.permissions:id,name', 'asignacion.puesto.empresasCobertura', 'asignacion.puesto.sedesCobertura'])->get();
        $resultado = [];
        foreach ($filas as $fila) {
            $mapa = match ($fila->alcance) {
                'global' => null,
                'empresa' => [$fila->empresa_id => null],
                'sede' => [$fila->empresa_id => [$fila->sede_id]],
            };
            if ($fila->asignacion) {
                $cobertura = app(CoberturaPuesto::class);
                $mapa = $cobertura->interseccion($mapa, $cobertura->mapa($fila->asignacion->puesto));
            }
            if ($mapa === []) {
                continue;
            }
            foreach ($fila->rol->permissions as $permiso) {
                $resultado[$permiso->name][] = $mapa;
            }
        }
        request()->attributes->set($cache, $resultado);

        return $resultado;
    }
}
