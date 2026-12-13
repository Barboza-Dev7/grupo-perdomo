<?php

namespace Modules\Organizacion\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Asignacion;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Departamento;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Marca;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Models\Sede;
use Modules\Organizacion\Policies\AsignacionPolicy;
use Modules\Organizacion\Policies\CargoPolicy;
use Modules\Organizacion\Policies\EmpleadoPolicy;
use Modules\Organizacion\Policies\EmpresaPolicy;
use Modules\Organizacion\Policies\EstructuraPolicy;
use Modules\Organizacion\Policies\MarcaPolicy;
use Modules\Organizacion\Policies\PuestoPolicy;
use Modules\Organizacion\Policies\SedePolicy;

class OrganizacionServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Area::class, EstructuraPolicy::class);
        Gate::policy(Asignacion::class, AsignacionPolicy::class);
        Gate::policy(Cargo::class, CargoPolicy::class);
        Gate::policy(Departamento::class, EstructuraPolicy::class);
        Gate::policy(Empleado::class, EmpleadoPolicy::class);
        Gate::policy(Empresa::class, EmpresaPolicy::class);
        Gate::policy(Marca::class, MarcaPolicy::class);
        Gate::policy(Puesto::class, PuestoPolicy::class);
        Gate::policy(Sede::class, SedePolicy::class);

        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'organizacion');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
    }
}
