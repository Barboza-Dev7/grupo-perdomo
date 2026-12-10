<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use Modules\Organizacion\Models\Asignacion;

class AsignacionPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Asignacion $asignacion): bool
    {
        return $user->hasRole('admin');
    }
}
