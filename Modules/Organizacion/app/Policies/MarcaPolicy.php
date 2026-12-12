<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use App\Support\AccesoPorAlcance;
use Modules\Organizacion\Models\Marca;

class MarcaPolicy
{
    public function create(User $user): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.marcas.create');
    }

    public function update(User $user, Marca $marca): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.marcas.update');
    }
}
