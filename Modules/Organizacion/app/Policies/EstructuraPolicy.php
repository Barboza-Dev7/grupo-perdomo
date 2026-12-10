<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Departamento;

class EstructuraPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Area|Departamento $registro): bool
    {
        return $user->hasRole('admin');
    }
}
