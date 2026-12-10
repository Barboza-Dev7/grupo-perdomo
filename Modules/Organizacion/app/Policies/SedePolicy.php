<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use Modules\Organizacion\Models\Sede;

class SedePolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Sede $sede): bool
    {
        return $user->hasRole('admin');
    }
}
