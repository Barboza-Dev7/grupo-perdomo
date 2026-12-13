<?php

namespace Modules\Posventa\Providers;

use Illuminate\Support\ServiceProvider;

class PosventaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'posventa');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
    }
}
