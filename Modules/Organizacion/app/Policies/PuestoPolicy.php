<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use App\Support\AccesoPorAlcance;
use Modules\Organizacion\Models\Puesto;

class PuestoPolicy
{
    public function create(User $user): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.puestos.create');
    }

    public function update(User $user, Puesto $puesto): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.puestos.update');
    }
}
