<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use Modules\Organizacion\Models\Empleado;

class EmpleadoPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Empleado $empleado): bool
    {
        return $user->hasRole('admin');
    }
}
