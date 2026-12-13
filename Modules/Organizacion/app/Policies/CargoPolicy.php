<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use App\Support\AccesoPorAlcance;
use Modules\Organizacion\Models\Cargo;

class CargoPolicy
{
    public function create(User $user): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.cargos.create');
    }

    public function update(User $user, Cargo $cargo): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.cargos.update');
    }
}
