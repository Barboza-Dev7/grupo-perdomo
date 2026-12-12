<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use App\Support\AccesoPorAlcance;
use Modules\Organizacion\Models\Empresa;

class EmpresaPolicy
{
    public function create(User $user): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.empresas.create');
    }

    public function update(User $user, Empresa $empresa): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.empresas.update', $empresa->id);
    }
}
