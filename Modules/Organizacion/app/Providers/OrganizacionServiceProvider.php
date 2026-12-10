<?php

namespace Modules\Organizacion\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Marca;
use Modules\Organizacion\Models\Sede;
use Modules\Organizacion\Policies\EmpresaPolicy;
use Modules\Organizacion\Policies\MarcaPolicy;
use Modules\Organizacion\Policies\SedePolicy;

class OrganizacionServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Empresa::class, EmpresaPolicy::class);
        Gate::policy(Marca::class, MarcaPolicy::class);
        Gate::policy(Sede::class, SedePolicy::class);

        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'organizacion');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
    }
}
