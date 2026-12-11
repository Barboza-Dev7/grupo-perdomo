<?php

namespace Modules\Organizacion\Http\Controllers;

use App\Http\Responses\PanelPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Organizacion\Http\Requests\AsignacionRequest;
use Modules\Organizacion\Models\Asignacion;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Support\CoberturaPuesto;
use Modules\Organizacion\Support\FechaOperativa;
use Modules\Organizacion\Support\FiltrosPuestos;
use Modules\Organizacion\Support\GuardarAsignacion;
use Modules\Organizacion\Support\SupervisorResolver;

class AsignacionController
{
    public function index(Request $request, FiltrosPuestos $consulta): Response
    {
        $hoy = FechaOperativa::hoy()->toDateString();
        $buscar = $request->query('buscar');
        $buscar = is_string($buscar) ? str($buscar)->squish()->limit(100, '')->toString() : '';
        $estado = $request->query('estado');
        $estado = in_array($estado, ['asignados', 'sin-asignacion', 'multiples'], true) ? $estado : '';
        $filtros = $consulta->leer($request);
        $opciones = $consulta->opciones(incluirPuestos: true);
        $vigentes = fn ($query) => $query->vigentesConEmpleadoActivo($hoy);
        $filtradas = fn ($query) => $vigentes($query)->whereHas('puesto', fn ($puesto) => $consulta->aplicar($puesto, $filtros));

        $empleadosTotal = Empleado::query()->count();
        $asignadosTotal = Empleado::query()->whereHas('asignaciones', $vigentes)->count();
        $multiplesTotal = Empleado::query()->whereHas('asignaciones', $vigentes, '>=', 2)->count();

        $empleados = Empleado::query()
            ->with(['asignaciones' => fn ($query) => $filtradas($query)->with(['puesto.cargo', 'puesto.sede', 'puesto.empresa'])
                ->orderByDesc('principal')->orderBy('fecha_inicio')])
            ->withCount(['asignaciones as asignaciones_vigentes_count' => $vigentes])
            ->when($estado === 'asignados', fn ($query) => $query->whereHas('asignaciones', $vigentes))
            ->when($estado === 'sin-asignacion', fn ($query) => $query->whereDoesntHave('asignaciones', $vigentes))
            ->when($estado === 'multiples', fn ($query) => $query->whereHas('asignaciones', $vigentes, '>=', 2))
            ->when(array_filter($filtros), fn ($query) => $query->whereHas('asignaciones', $filtradas))
            ->when($buscar !== '', function (Builder $query) use ($buscar): void {
                foreach (explode(' ', $buscar) as $termino) {
                    $patron = '%'.$termino.'%';
                    $query->where(fn (Builder $filtro) => $filtro->whereLike('nombres', $patron)->orWhereLike('apellidos', $patron));
                }
            })
            ->orderBy('apellidos')->orderBy('nombres')->orderBy('id')->paginate(10)->withQueryString();

        return PanelPage::render($request, 'organizacion::asignaciones.index', 'organizacion::asignaciones.content',
            compact('empleados', 'empleadosTotal', 'asignadosTotal', 'multiplesTotal', 'buscar', 'estado', 'filtros', 'opciones'));
    }

    public function perfil(Empleado $empleado): View
    {
        return view('organizacion::empleados.perfil', compact('empleado'));
    }

    public function historial(Empleado $empleado): View
    {
        return $this->perfilAsignaciones($empleado);
    }

    public function create(Request $request, Empleado $empleado): View
    {
        Gate::authorize('create', Asignacion::class);
        $inicio = FechaOperativa::hoy();
        $traslado = filter_var($request->query('traslado'), FILTER_VALIDATE_INT);
        $origen = $traslado ? $empleado->asignaciones()->with('puesto')->findOrFail($traslado) : null;

        return $this->formulario($request, $empleado, new Asignacion([
            'activo' => true, 'fecha_inicio' => $inicio,
            'puesto_id' => filter_var($request->query('puesto'), FILTER_VALIDATE_INT) ?: null,
            'principal' => $origen?->principal ?? false,
        ]), $origen);
    }

    public function edit(Request $request, Empleado $empleado, Asignacion $asignacion): View
    {
        Gate::authorize('update', $asignacion);

        return $this->formulario($request, $empleado, $asignacion);
    }

    public function store(AsignacionRequest $request, Empleado $empleado, GuardarAsignacion $guardar): RedirectResponse
    {
        return $this->guardar($request, $guardar, $empleado, null);
    }

    public function update(AsignacionRequest $request, Empleado $empleado, Asignacion $asignacion, GuardarAsignacion $guardar): RedirectResponse
    {
        return $this->guardar($request, $guardar, $empleado, $asignacion);
    }

    private function guardar(AsignacionRequest $request, GuardarAsignacion $guardar, Empleado $empleado, ?Asignacion $asignacion): RedirectResponse
    {
        try {
            $guardar($empleado, $asignacion, $request->validated());
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($request->urlDelFormulario());
        }

        return to_route('organizacion.empleados.asignaciones.index', $empleado)
            ->with('asignacion_status', $asignacion ? 'Asignación actualizada.' : 'Ocupación registrada.');
    }

    private function perfilAsignaciones(Empleado $empleado, array $datos = []): View
    {
        $hoy = FechaOperativa::hoy()->toDateString();
        $asignaciones = $empleado->asignaciones()->with(['puesto.cargo.area', 'puesto.cargo.departamento', 'puesto.empresa', 'puesto.sede', 'puesto.puestoSuperior'])
            ->orderByDesc('fecha_inicio')->orderByDesc('id')->paginate(12);
        $resolver = app(SupervisorResolver::class)->cargar();

        return view('organizacion::empleados.perfil', compact('empleado', 'asignaciones', 'hoy', 'resolver') + $datos);
    }

    private function formulario(Request $request, Empleado $empleado, Asignacion $edicion, ?Asignacion $origen = null): View
    {
        $edicion->loadMissing(['puesto.empresa', 'puesto.sede', 'puesto.cargo']);
        $puestos = $edicion->exists ? collect() : Puesto::query()->habilitados()->orderBy('nombre')
            ->with(['empresa', 'sede', 'cargo.area', 'cargo.departamento', 'puestoSuperior', 'empresasCobertura', 'sedesCobertura',
                'asignaciones' => fn ($query) => $query->where('activo', true)
                    ->select('id', 'puesto_id', 'fecha_inicio', 'fecha_fin'),
            ])->get();
        $resolverFormulario = $puestos->isEmpty() ? null : app(SupervisorResolver::class)->cargar();
        $cobertura = app(CoberturaPuesto::class);
        $ubicaciones = $puestos->isEmpty() ? [] : $cobertura->catalogos();
        $datos = compact('empleado', 'edicion', 'puestos', 'origen', 'resolverFormulario', 'cobertura', 'ubicaciones');

        return $request->header('HX-Target') === 'asignacion-panel'
            ? view('organizacion::asignaciones.drawer', $datos)
            : $this->perfilAsignaciones($empleado, $datos);
    }
}
