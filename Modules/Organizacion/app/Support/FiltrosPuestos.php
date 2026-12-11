<?php

namespace Modules\Organizacion\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Departamento;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Models\Sede;

final class FiltrosPuestos
{
    private const CAMPOS = ['empresa', 'sede', 'area', 'departamento', 'cargo', 'puesto'];

    public function leer(Request $request): array
    {
        $filtros = [];
        foreach (self::CAMPOS as $campo) {
            $filtros[$campo] = filter_var($request->query($campo), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        }

        return $filtros;
    }

    public function aplicar(Builder $query, array $filtros): Builder
    {
        if ($filtros['empresa']) {
            $query->cubreEmpresa($filtros['empresa']);
        }
        if ($filtros['sede']) {
            $sede = Sede::query()->find($filtros['sede']);
            if ($sede && (! $filtros['empresa'] || $filtros['empresa'] === $sede->empresa_id)) {
                $query->cubreSede($sede);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return $query->when($filtros['cargo'], fn (Builder $q) => $q->where('cargo_id', $filtros['cargo']))->when($filtros['puesto'], fn (Builder $q) => $q->whereKey($filtros['puesto']))
            ->when($filtros['area'] || $filtros['departamento'], fn (Builder $q) => $q->whereHas('cargo',
                fn (Builder $cargo) => $cargo
                    ->when($filtros['area'], fn (Builder $q) => $q->where('area_id', $filtros['area']))
                    ->when($filtros['departamento'], fn (Builder $q) => $q->where('departamento_id', $filtros['departamento']))));
    }

    public function opciones(bool $incluirPuestos = false): array
    {
        $opciones = [
            'empresa' => ['Empresa', Empresa::query()->orderBy('razon_social')->pluck('razon_social', 'id')],
            'sede' => ['Sede', Sede::query()->orderBy('nombre')->pluck('nombre', 'id')],
            'area' => ['Área', Area::query()->orderBy('nombre')->pluck('nombre', 'id')],
            'departamento' => ['Departamento', Departamento::query()->orderBy('nombre')->pluck('nombre', 'id')],
            'cargo' => ['Cargo', Cargo::query()->orderBy('nombre')->pluck('nombre', 'id')],
        ];
        if ($incluirPuestos) {
            $opciones['puesto'] = ['Puesto', Puesto::query()->orderBy('nombre')->pluck('nombre', 'id')];
        }

        return $opciones;
    }
}
