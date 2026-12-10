<?php

namespace Modules\Organizacion\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Organizacion\Http\Requests\EstructuraRequest;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Departamento;

class DepartamentoController
{
    public function create(Area $area): View
    {
        Gate::authorize('create', Departamento::class);

        return view('organizacion::areas.form', ['registro' => new Departamento(['activo' => true]), 'area' => $area]);
    }

    public function store(EstructuraRequest $request, Area $area): RedirectResponse
    {
        $area->departamentos()->create($request->validated());

        return to_route('organizacion.areas.index', ['area' => $area->id])->with('estructura_status', 'Departamento creado correctamente.');
    }

    public function edit(Area $area, Departamento $departamento): View
    {
        Gate::authorize('update', $departamento);

        return view('organizacion::areas.form', ['registro' => $departamento, 'area' => $area]);
    }

    public function update(EstructuraRequest $request, Area $area, Departamento $departamento): RedirectResponse
    {
        $departamento->update($request->validated());

        return to_route('organizacion.areas.index', ['area' => $area->id])->with('estructura_status', 'Departamento actualizado correctamente.');
    }
}
