<?php

namespace Modules\Organizacion\Policies;

use App\Models\User;
use App\Support\AccesoPorAlcance;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Departamento;

class EstructuraPolicy
{
    public function create(User $user): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.areas.create') || in_array(request()->attributes->get('accion_autorizada'), ['organizacion.areas.departamentos.create', 'organizacion.areas.departamentos.store'], true);
    }

    public function update(User $user, Area|Departamento $registro): bool
    {
        return app(AccesoPorAlcance::class)->permite($user, 'organization.areas.update') || in_array(request()->attributes->get('accion_autorizada'), ['organizacion.areas.departamentos.edit', 'organizacion.areas.departamentos.update'], true);
    }
}
