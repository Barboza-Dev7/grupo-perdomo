<?php

namespace Modules\Organizacion\Http\Controllers;

use App\Http\Responses\PanelPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Organizacion\Http\Requests\CargoRequest;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Cargo;

class CargoController
{
    public function index(Request $request): Response
    {
        $buscar = $request->query('buscar');
        $buscar = is_string($buscar) ? str($buscar)->trim()->limit(100, '')->toString() : '';
        $area = filter_var($request->query('area'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $estado = $request->query('estado');
        $estado = in_array($estado, ['activo', 'inactivo'], true) ? $estado : '';

        $cargos = Cargo::query()
            ->with(['area:id,nombre', 'departamento:id,nombre'])
            ->when($buscar !== '', fn (Builder $query) => $query->whereLike('nombre', '%'.$buscar.'%'))
            ->when($area !== null, fn (Builder $query) => $query->where('area_id', $area))
            ->when($estado !== '', fn (Builder $query) => $query->where('activo', $estado === 'activo'))
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate(10)
            ->appends(['buscar' => $buscar !== '' ? $buscar : null, 'area' => $area, 'estado' => $estado ?: null]);

        return PanelPage::render($request, 'organizacion::cargos.index', 'organizacion::cargos.content', [
            'cargos' => $cargos,
            'cargosTotal' => Cargo::query()->count(),
            'cargosActivos' => Cargo::query()->where('activo', true)->count(),
            'areas' => Area::query()->orderBy('nombre')->get(['id', 'nombre']),
            'buscar' => $buscar,
            'areaFiltro' => $area,
            'estado' => $estado,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Cargo::class);

        return $this->form(new Cargo(['activo' => true]));
    }

    public function store(CargoRequest $request): RedirectResponse
    {
        Cargo::create($request->validated());

        return to_route('organizacion.cargos.index')->with('cargo_status', 'Cargo creado correctamente.');
    }

    public function edit(Cargo $cargo): View
    {
        Gate::authorize('update', $cargo);

        return $this->form($cargo);
    }

    public function update(CargoRequest $request, Cargo $cargo): RedirectResponse
    {
        $cargo->update($request->validated());

        return to_route('organizacion.cargos.index')->with('cargo_status', 'Cargo actualizado correctamente.');
    }

    private function form(Cargo $cargo): View
    {
        return view('organizacion::cargos.form', [
            'cargo' => $cargo,
            'areas' => Area::query()
                ->with(['departamentos' => fn ($query) => $query->select('id', 'area_id', 'nombre')->orderBy('nombre')])
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
        ]);
    }
}
