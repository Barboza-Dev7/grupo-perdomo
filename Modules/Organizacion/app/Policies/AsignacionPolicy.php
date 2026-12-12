<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use App\Support\AccesoPorAlcance;
use Modules\Organizacion\Models\Asignacion;

class AsignacionPolicy
{
    public function create(User $user): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.asignaciones.create');
    }

    public function update(User $user, Asignacion $asignacion): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.asignaciones.update');
    }
}
