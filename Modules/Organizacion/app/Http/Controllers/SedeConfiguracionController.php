<?php

namespace Modules\Organizacion\Http\Controllers;

use App\Http\Responses\PanelPage;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Organizacion\Http\Requests\SedeConfiguracionRequest;
use Modules\Organizacion\Models\Sede;
use Modules\Organizacion\Support\SedeConfiguracion;

class SedeConfiguracionController
{
    public function show(Request $request, Sede $sede): Response
    {
        $sede->loadMissing('empresa:id,razon_social');

        return PanelPage::render($request, 'organizacion::sedes.show', 'organizacion::sedes.detail', [
            'sede' => $sede,
            'configuracion' => [
                'areas' => $this->opciones($sede->areas(), 'Áreas habilitadas'),
                'marcas' => $this->opciones($sede->marcas(), 'Marcas asociadas'),
            ],
        ]);
    }

    public function update(SedeConfiguracionRequest $request, Sede $sede, SedeConfiguracion $configuracion): RedirectResponse
    {
        $configuracion->actualizar($sede, $request->validated());

        return to_route('organizacion.sedes.configuracion', $sede)
            ->with('sede_configuracion_status', 'Configuración guardada correctamente.');
    }

    private function opciones(BelongsToMany $relacion, string $titulo): array
    {
        $modelo = $relacion->getRelated();
        $asignadas = $relacion->wherePivot('activo', true)->pluck($modelo->qualifyColumn('id'));

        return [
            'titulo' => $titulo,
            'asignadas' => $asignadas,
            'registros' => $modelo->newQuery()
                ->where('activo', true)
                ->orWhereIn('id', $asignadas)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'activo']),
        ];
    }
}
