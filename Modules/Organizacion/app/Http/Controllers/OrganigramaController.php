<?php

namespace Modules\Organizacion\Http\Controllers;

use App\Http\Responses\PanelPage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Organizacion\Models\Asignacion;
use Modules\Organizacion\Support\Organigrama;

class OrganigramaController
{
    public function index(Request $request, Organigrama $organigrama): Response
    {
        $asignaciones = Asignacion::query()->vigentes(today()->toDateString())
            ->with([
                'empleado:id,nombres,apellidos,foto',
                'empresa:id,razon_social',
                'sede:id,nombre',
                'sede.marcas' => fn ($query) => $query->where('marcas.activo', true)
                    ->where('sede_marca.activo', true)->select('marcas.id', 'marcas.nombre'),
                'cargo:id,nombre,area_id,departamento_id',
                'cargo.area:id,nombre',
                'cargo.departamento:id,nombre',
            ])
            ->orderBy('id')->get(['id', 'empleado_id', 'empresa_id', 'sede_id', 'cargo_id', 'supervisor_asignacion_id']);

        return PanelPage::render($request, 'organizacion::organigrama.index', 'organizacion::organigrama.content', [
            'organigrama' => $organigrama->construir($asignaciones),
        ]);
    }
}
