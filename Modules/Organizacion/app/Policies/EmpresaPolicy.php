<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use Modules\Organizacion\Models\Empresa;

class EmpresaPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Empresa $empresa): bool
    {
        return $user->hasRole('admin');
    }
}
