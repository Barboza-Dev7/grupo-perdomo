<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use App\Support\AccesoPorAlcance;
use Modules\Organizacion\Models\Sede;

class SedePolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('admin') || collect(app(AccesoPorAlcance::class)->alcances($user)['organization.sedes.create'] ?? [])
            ->contains(fn ($mapa) => $mapa === null || in_array(null, $mapa, true)) || in_array(request()->attributes->get('accion_autorizada'), ['organizacion.sedes.store'], true);
    }

    public function update(User $user, Sede $sede): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.sedes.update', $sede->empresa_id, $sede->id) || in_array(request()->attributes->get('accion_autorizada'), ['organizacion.sedes.configuracion.update'], true);
    }
}
