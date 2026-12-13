<?php

namespace App\Http\Controllers;

use App\Http\Responses\PanelPage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Support\SesionesAcceso;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class ControlAccesoController
{
    public function __invoke(Request $request, SesionesAcceso $sesiones): Response
    {
        return PanelPage::render($request, 'control-acceso', 'control-acceso-content', [
            'stats' => [
                ['organization', 'Usuarios', User::query()->gestionables()->count()],
                ['shield', 'Roles', Role::query()->where('guard_name', 'web')->count()],
                ['key', 'Permisos', Permission::query()->where('guard_name', 'web')->count()],
                ['monitor', 'Sesiones vigentes', $sesiones->disponible() ? $sesiones->vigentes()->count() : '—'],
            ],
        ]);
    }

}
