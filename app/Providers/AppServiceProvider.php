<?php

namespace App\Providers;

use App\Http\Middleware\VerificarAccesoCuenta;
use App\Models\User;
use App\Support\AccesoPorAlcance;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Organizacion\Models\Sede;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(AccesoPorAlcance::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('administrar-control-acceso', fn (User $user): bool => $user->hasRole('admin'));

        foreach (config('permisos') as $modulo) {
            foreach ($modulo['grupos'] as $grupo) {
                foreach (array_keys($grupo['permisos']) as $permiso) {
                    Gate::define($permiso, fn (User $user, ?Sede $sede = null): bool => app(AccesoPorAlcance::class)->permite($user, $permiso, $sede?->empresa_id, $sede?->id));
                }
            }
        }

        Gate::define('operar-en-sede', fn (User $user, string $permiso, Sede $sede): bool => $sede->exists && $sede->activo && app(AccesoPorAlcance::class)->permite($user, $permiso, $sede->empresa_id, $sede->id));

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'web' && $event->user instanceof User && request()->hasSession()) {
                request()->attributes->set('actividad.inicio', $event->user->id);
                request()->session()->put(VerificarAccesoCuenta::VERSION_SESION, (int) $event->user->version_acceso);
                User::query()->whereKey($event->user->id)->whereNull('acceso_bloqueado_en')->update(['ultimo_acceso_en' => now()]);
            }
        });
    }
}
