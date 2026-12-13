<?php

namespace Modules\Organizacion\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Support\AccesoEmpleado;

final class EmpleadoAccesoController
{
    public function __construct(private readonly AccesoEmpleado $acceso) {}

    public function show(Empleado $empleado): View
    {
        Gate::authorize('update', $empleado);

        $empleado->load('usuario');
        $eventosAcceso = $empleado->eventosAcceso()->with('autor:id,name')->latest('id')->paginate(10);

        return view('organizacion::empleados.perfil', [
            'empleado' => $empleado, 'seccion' => 'acceso', 'eventosAcceso' => $eventosAcceso,
        ]);
    }

    public function store(Request $request, Empleado $empleado): RedirectResponse
    {
        Gate::authorize('update', $empleado);

        $datos = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);
        $datos['email'] = Str::lower($datos['email']);

        $this->acceso->crear($empleado, $datos);

        return $this->volver($empleado, 'Cuenta creada y vinculada.');
    }

    public function link(Request $request, Empleado $empleado): RedirectResponse
    {
        Gate::authorize('update', $empleado);

        $datos = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $this->acceso->vincular($empleado, Str::lower($datos['email']));

        return $this->volver($empleado, 'Cuenta vinculada.');
    }

    public function destroy(Empleado $empleado): RedirectResponse
    {
        Gate::authorize('update', $empleado);
        $this->acceso->desvincular($empleado);

        return $this->volver($empleado, 'Cuenta desvinculada y bloqueada.');
    }

    public function reactivate(Empleado $empleado): RedirectResponse
    {
        Gate::authorize('update', $empleado);
        $this->acceso->reactivar($empleado);

        return $this->volver($empleado, 'Acceso reactivado.');
    }

    private function volver(Empleado $empleado, string $mensaje): RedirectResponse
    {
        return to_route('organizacion.empleados.acceso.show', $empleado)->with('acceso_status', $mensaje);
    }
}
