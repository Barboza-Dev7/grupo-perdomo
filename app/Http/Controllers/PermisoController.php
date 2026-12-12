<?php

namespace App\Http\Controllers;

use App\Http\Responses\PanelPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\Permission\Models\Permission;

final class PermisoController
{
    public function __invoke(Request $request): Response
    {
        $catalogo = Permission::query()->where('guard_name', 'web')
            ->whereNotNull('modulo')->whereNotNull('grupo');
        $gruposRegistrados = (clone $catalogo)->select('modulo', 'grupo')->distinct()->get()->groupBy('modulo');
        $etiquetas = config('permisos');
        $modulosDisponibles = $gruposRegistrados->keys()->sortBy(
            fn (string $clave) => $etiquetas[$clave]['nombre'] ?? $clave,
            SORT_NATURAL | SORT_FLAG_CASE,
        )->mapWithKeys(fn (string $clave) => [$clave => $etiquetas[$clave]['nombre'] ?? $clave]);

        $modulo = $request->query('modulo');
        $modulo = is_string($modulo) && $modulosDisponibles->has($modulo) ? $modulo : '';
        $gruposDisponibles = $modulo === '' ? $gruposRegistrados->collapse() : $gruposRegistrados->get($modulo);
        $gruposDisponibles = $gruposDisponibles->mapWithKeys(fn (Permission $fila) => [
            $fila->grupo => $etiquetas[$fila->modulo]['grupos'][$fila->grupo]['nombre'] ?? $fila->grupo,
        ])->sort(SORT_NATURAL | SORT_FLAG_CASE);

        $grupo = $request->query('grupo');
        $grupo = is_string($grupo) && $gruposDisponibles->has($grupo) ? $grupo : '';
        $buscar = $request->query('buscar');
        $buscar = is_string($buscar) ? str($buscar)->squish()->limit(120, '')->toString() : '';
        $termino = '%'.strtr(mb_strtolower($buscar), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        $resultados = (clone $catalogo)
            ->with('roles:id,name')
            ->when($modulo !== '', fn (Builder $query) => $query->where('modulo', $modulo))
            ->when($grupo !== '', fn (Builder $query) => $query->where('grupo', $grupo))
            ->when($buscar !== '', fn (Builder $query) => $query->whereRaw(
                "(LOWER(nombre_visible) LIKE ? ESCAPE '!' OR LOWER(name) LIKE ? ESCAPE '!')",
                [$termino, $termino],
            ))
            ->orderBy('id')->get()->groupBy(['modulo', 'grupo']);

        $stats = [
            ['key', 'Permisos registrados', $catalogo->count()],
            ['layers', 'Módulos', $modulosDisponibles->count()],
            ['briefcase', 'Grupos funcionales', $gruposRegistrados->sum(fn ($grupos) => $grupos->count())],
        ];

        return PanelPage::render($request, 'control-acceso.permisos.index', 'control-acceso.permisos.content', compact(
            'stats', 'resultados', 'etiquetas', 'modulosDisponibles', 'gruposDisponibles', 'modulo', 'grupo', 'buscar',
        ));
    }
}
