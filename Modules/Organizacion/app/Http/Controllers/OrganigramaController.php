<?php

namespace Modules\Organizacion\Http\Controllers;

use App\Http\Responses\PanelPage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Organizacion\Support\Organigrama;
use Modules\Organizacion\Support\SupervisorResolver;

class OrganigramaController
{
    public function index(Request $request, Organigrama $organigrama, SupervisorResolver $resolver): Response
    {
        return PanelPage::render($request, 'organizacion::organigrama.index', 'organizacion::organigrama.content', [
            'organigrama' => $organigrama->construir($resolver->cargar()),
        ]);
    }
}
