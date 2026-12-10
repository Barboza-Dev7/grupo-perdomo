<?php

namespace Modules\Organizacion\Http\Controllers;

use App\Http\Responses\PanelPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Organizacion\Http\Requests\SedeRequest;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Sede;

class SedeController
{
    public function index(Request $request): Response
    {
        $buscar = $request->query('buscar');
        $buscar = is_string($buscar) ? str($buscar)->trim()->limit(150, '')->toString() : '';
        $estado = $request->query('estado');

        if (! in_array($estado, ['activa', 'inactiva'], true)) {
            $estado = '';
        }

        $sedes = Sede::query()
            ->with('empresa:id,razon_social')
            ->when($buscar !== '', function (Builder $query) use ($buscar): void {
                $pattern = '%'.$buscar.'%';

                $query->where(function (Builder $query) use ($pattern): void {
                    $query->whereLike('nombre', $pattern)
                        ->orWhereLike('departamento', $pattern)
                        ->orWhereLike('ciudad', $pattern)
                        ->orWhereHas('empresa', fn (Builder $empresa) => $empresa->whereLike('razon_social', $pattern));
                });
            })
            ->when($estado !== '', fn (Builder $query) => $query->where('activo', $estado === 'activa'))
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate(10)
            ->appends(['buscar' => $buscar !== '' ? $buscar : null, 'estado' => $estado !== '' ? $estado : null]);

        return PanelPage::render($request, 'organizacion::sedes.index', 'organizacion::sedes.content', [
            'sedes' => $sedes,
            'sedesTotal' => Sede::query()->count(),
            'sedesActivas' => Sede::query()->where('activo', true)->count(),
            'buscar' => $buscar,
            'estado' => $estado,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Sede::class);

        return $this->form(new Sede(['activo' => true]));
    }

    public function store(SedeRequest $request): RedirectResponse
    {
        Sede::create($request->validated());

        return to_route('organizacion.sedes.index')->with('sede_status', 'Sede creada correctamente.');
    }

    public function edit(Sede $sede): View
    {
        Gate::authorize('update', $sede);

        return $this->form($sede);
    }

    public function update(SedeRequest $request, Sede $sede): RedirectResponse
    {
        $sede->update($request->validated());

        return to_route('organizacion.sedes.index')->with('sede_status', 'Sede actualizada correctamente.');
    }

    private function form(Sede $sede): View
    {
        return view('organizacion::sedes.form', [
            'sede' => $sede,
            'empresas' => Empresa::query()->orderBy('razon_social')->get(['id', 'razon_social']),
        ]);
    }
}
