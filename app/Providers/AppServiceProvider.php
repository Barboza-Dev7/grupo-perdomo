<?php

namespace App\Providers;

use App\Http\Middleware\VerificarAccesoCuenta;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('administrar-control-acceso', fn (User $user): bool => $user->hasRole('admin'));

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'web' && $event->user instanceof User && request()->hasSession()) {
                request()->session()->put(VerificarAccesoCuenta::VERSION_SESION, (int) $event->user->version_acceso);
            }
        });
    }
}
