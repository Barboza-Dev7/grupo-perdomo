<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use Modules\Organizacion\Models\Marca;

class MarcaPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Marca $marca): bool
    {
        return $user->hasRole('admin');
    }
}
