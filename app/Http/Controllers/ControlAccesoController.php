<?php

namespace App\Http\Controllers;

use App\Http\Responses\PanelPage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class ControlAccesoController
{
    public function __invoke(Request $request): Response
    {
        return PanelPage::render($request, 'control-acceso', 'control-acceso-content', [
            'stats' => [
                ['organization', 'Usuarios', User::query()->count()],
                ['shield', 'Roles', Role::query()->where('guard_name', 'web')->count()],
                ['key', 'Permisos', Permission::query()->where('guard_name', 'web')->count()],
                ['monitor', 'Sesiones activas', $this->sesionesActivas() ?? '—'],
            ],
        ]);
    }

    private function sesionesActivas(): ?int
    {
        if (config('session.driver') !== 'database') {
            return null;
        }

        return DB::connection(config('session.connection'))->table(config('session.table'))
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime'))->timestamp)
            ->count();
    }
}
