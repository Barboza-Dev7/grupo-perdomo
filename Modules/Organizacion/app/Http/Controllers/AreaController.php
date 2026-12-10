<?php

namespace Modules\Organizacion\Http\Controllers;

use App\Http\Responses\PanelPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Organizacion\Http\Requests\EstructuraRequest;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Departamento;

class AreaController
{
    public function index(Request $request): Response
    {
        $buscar = $request->query('buscar');
        $buscar = is_string($buscar) ? str($buscar)->trim()->limit(100, '')->toString() : '';
        $idSeleccionado = filter_var($request->query('area'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        $areas = Area::query()
            ->withCount('departamentos')
            ->when($buscar !== '', fn (Builder $query) => $query->whereLike('nombre', '%'.$buscar.'%'))
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate(10, ['*'], 'pagina_areas')
            ->appends(['buscar' => $buscar !== '' ? $buscar : null]);

        $seleccionada = $idSeleccionado
            ? Area::query()->find($idSeleccionado) ?? $areas->first()
            : $areas->first();

        $departamentos = $seleccionada?->departamentos()
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate(8, ['*'], 'pagina_departamentos')
            ->appends([
                'area' => $seleccionada?->id,
                'buscar' => $buscar !== '' ? $buscar : null,
                'pagina_areas' => $areas->currentPage(),
            ]);

        return PanelPage::render($request, 'organizacion::areas.index', 'organizacion::areas.content', [
            'areas' => $areas,
            'seleccionada' => $seleccionada,
            'departamentos' => $departamentos,
            'areasTotal' => Area::query()->count(),
            'areasActivas' => Area::query()->where('activo', true)->count(),
            'departamentosTotal' => Departamento::query()->count(),
            'buscar' => $buscar,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Area::class);

        return view('organizacion::areas.form', ['registro' => new Area(['activo' => true]), 'area' => null]);
    }

    public function store(EstructuraRequest $request): RedirectResponse
    {
        $area = new Area;
        $this->save($area, $request->validated());

        return to_route('organizacion.areas.index', ['area' => $area->id])->with('estructura_status', 'Área creada correctamente.');
    }

    public function edit(Area $area): View
    {
        Gate::authorize('update', $area);

        return view('organizacion::areas.form', ['registro' => $area, 'area' => null]);
    }

    public function update(EstructuraRequest $request, Area $area): RedirectResponse
    {
        $this->save($area, $request->validated());

        return to_route('organizacion.areas.index', ['area' => $area->id])->with('estructura_status', 'Área actualizada correctamente.');
    }

    private function save(Area $area, array $data): void
    {
        try {
            $area->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nombre' => 'Ya existe un área con este nombre.']);
        }
    }
}
