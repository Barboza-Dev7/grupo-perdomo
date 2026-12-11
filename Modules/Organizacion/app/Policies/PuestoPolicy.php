<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use Modules\Organizacion\Models\Puesto;

class PuestoPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Puesto $puesto): bool
    {
        return $user->hasRole('admin');
    }
}
