<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use Modules\Organizacion\Models\Cargo;

class CargoPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Cargo $cargo): bool
    {
        return $user->hasRole('admin');
    }
}
