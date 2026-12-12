<?php

namespace Modules\Organizacion\Http\Controllers;

use App\Http\Responses\PanelPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Organizacion\Http\Requests\EmpleadoRequest;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Support\AccesoEmpleado;
use Modules\Organizacion\Support\CerrarAsignaciones;
use Modules\Organizacion\Support\ImageStorage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmpleadoController
{
    public function __construct(
        private readonly ImageStorage $imagenes,
        private readonly CerrarAsignaciones $asignaciones,
        private readonly AccesoEmpleado $acceso,
    ) {}

    public function index(Request $request): Response
    {
        $buscar = $request->query('buscar');
        $buscar = is_string($buscar) ? str($buscar)->squish()->limit(100, '')->toString() : '';
        $estado = $request->query('estado');
        $estado = in_array($estado, ['activo', 'inactivo'], true) ? $estado : '';

        $visibles = app(\App\Support\AccesoPorAlcance::class)->empleados($request->user());
        $empleados = (clone $visibles)
            ->when($buscar !== '', function (Builder $query) use ($buscar): void {
                foreach (explode(' ', $buscar) as $termino) {
                    $patron = '%'.$termino.'%';
                    $query->where(fn (Builder $filtro) => $filtro
                        ->whereLike('nombres', $patron)
                        ->orWhereLike('apellidos', $patron)
                        ->orWhereLike('numero_documento', $patron));
                }
            })
            ->when($estado !== '', fn (Builder $query) => $query->where('activo', $estado === 'activo'))
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->orderBy('id')
            ->paginate(10)
            ->appends(['buscar' => $buscar !== '' ? $buscar : null, 'estado' => $estado ?: null]);

        return PanelPage::render($request, 'organizacion::empleados.index', 'organizacion::empleados.content', [
            'empleados' => $empleados,
            'empleadosTotal' => (clone $visibles)->count(),
            'empleadosActivos' => (clone $visibles)->where('activo', true)->count(),
            'buscar' => $buscar,
            'estado' => $estado,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Empleado::class);

        return view('organizacion::empleados.form', ['empleado' => new Empleado(['activo' => true])]);
    }

    public function store(EmpleadoRequest $request): RedirectResponse
    {
        return $this->guardar($request, new Empleado, 'Empleado registrado correctamente.');
    }

    public function edit(Empleado $empleado): View
    {
        Gate::authorize('update', $empleado);

        return view('organizacion::empleados.form', ['empleado' => $empleado]);
    }

    public function update(EmpleadoRequest $request, Empleado $empleado): RedirectResponse
    {
        return $this->guardar($request, $empleado, 'Empleado actualizado correctamente.');
    }

    public function foto(Empleado $empleado): StreamedResponse
    {
        return $this->imagenes->response($empleado->foto);
    }

    private function guardar(EmpleadoRequest $request, Empleado $empleado, string $mensaje): RedirectResponse
    {
        $datos = $request->validated();
        $fechaSalida = $datos['fecha_salida'] ?? null;
        unset($datos['fecha_salida']);

        try {
            $empleado->getConnection()->transaction(function () use ($empleado, $datos, $fechaSalida): void {
                $registro = $empleado->exists ? Empleado::query()->lockForUpdate()->findOrFail($empleado->id) : $empleado;
                if ($registro->exists && $registro->activo && ! (bool) $datos['activo']) {
                    if ($fechaSalida === null) {
                        throw ValidationException::withMessages(['fecha_salida' => 'Indica la fecha efectiva de salida.']);
                    }
                    $this->asignaciones->porSalida($registro, $fechaSalida);
                    $this->acceso->bloquearPorBaja($registro);
                }

                $this->imagenes->save($registro, $datos, 'organizacion/empleados', 'foto');
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->getMessage(), 'empleados_tipo_documento_numero_documento_unique')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['numero_documento' => EmpleadoRequest::DOCUMENTO_DUPLICADO]);
        }

        return to_route('organizacion.empleados.index')->with('empleado_status', $mensaje);
    }
}
