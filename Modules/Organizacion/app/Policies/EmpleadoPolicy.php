<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use App\Support\AccesoPorAlcance;
use Modules\Organizacion\Models\Empleado;

class EmpleadoPolicy
{
    public function create(User $user): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.empleados.create');
    }

    public function update(User $user, Empleado $empleado): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.empleados.update') || in_array(request()->attributes->get('accion_autorizada'), ['organizacion.empleados.acceso.show', 'organizacion.empleados.acceso.store', 'organizacion.empleados.acceso.link', 'organizacion.empleados.acceso.destroy', 'organizacion.empleados.acceso.reactivate'], true);
    }
}
