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
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Sede;
use Modules\Organizacion\Support\GuardarAsignacion;

class AsignacionController
{
    public function index(Request $request): Response
    {
        $hoy = today()->toDateString();
        $buscar = $request->query('buscar');
        $buscar = is_string($buscar) ? str($buscar)->squish()->limit(100, '')->toString() : '';
        $estado = $request->query('estado');
        $estado = in_array($estado, ['asignados', 'sin-asignacion'], true) ? $estado : '';
        $vigentes = fn (Builder $query) => $query->vigentes($hoy);
        $empleadosTotal = Empleado::query()->count();
        $asignadosTotal = Empleado::query()->whereHas('asignaciones', $vigentes)->count();

        $empleados = Empleado::query()
            ->with(['asignaciones' => fn ($query) => $query->vigentes($hoy)->with(['cargo', 'sede', 'empresa'])->orderBy('fecha_inicio')])
            ->when($estado === 'asignados', fn (Builder $query) => $query->whereHas('asignaciones', $vigentes))
            ->when($estado === 'sin-asignacion', fn (Builder $query) => $query->whereDoesntHave('asignaciones', $vigentes))
            ->when($buscar !== '', function (Builder $query) use ($buscar): void {
                foreach (explode(' ', $buscar) as $termino) {
                    $patron = '%'.$termino.'%';
                    $query->where(fn (Builder $filtro) => $filtro->whereLike('nombres', $patron)->orWhereLike('apellidos', $patron));
                }
            })
            ->orderBy('apellidos')->orderBy('nombres')->orderBy('id')->paginate(10)->withQueryString();

        return PanelPage::render($request, 'organizacion::asignaciones.index', 'organizacion::asignaciones.content', [
            'empleados' => $empleados,
            'empleadosTotal' => $empleadosTotal,
            'asignadosTotal' => $asignadosTotal,
            'buscar' => $buscar,
            'estado' => $estado,
        ]);
    }

    public function perfil(Empleado $empleado): View
    {
        return view('organizacion::empleados.perfil', ['empleado' => $empleado]);
    }

    public function historial(Empleado $empleado): View
    {
        return $this->perfilAsignaciones($empleado);
    }

    public function create(Request $request, Empleado $empleado): View
    {
        Gate::authorize('create', Asignacion::class);

        return $this->formulario($request, $empleado, new Asignacion(['activo' => true, 'fecha_inicio' => today()]));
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
            $total = $guardar($empleado, $asignacion, $request->validated());
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($request->urlDelFormulario());
        }

        $mensaje = match (true) {
            $asignacion !== null => 'Asignación actualizada correctamente.',
            $total > 1 => "Se registraron {$total} asignaciones corporativas.",
            default => 'Asignación registrada correctamente.',
        };

        return to_route('organizacion.empleados.asignaciones.index', $empleado)->with('asignacion_status', $mensaje);
    }

    private function perfilAsignaciones(Empleado $empleado, array $datos = []): View
    {
        $hoy = today()->toDateString();
        $asignaciones = $empleado->asignaciones()
            ->with(['cargo.area', 'cargo.departamento', 'empresa', 'sede', 'supervisor.empleado'])
            ->orderByDesc('fecha_inicio')->orderByDesc('id')->paginate(12);

        return view('organizacion::empleados.perfil', compact('empleado', 'asignaciones', 'hoy') + $datos);
    }

    private function formulario(Request $request, Empleado $empleado, Asignacion $edicion): View
    {
        $empresas = Empresa::query()
            ->where(fn ($query) => $query->where('activa', true)->orWhere('id', $edicion->empresa_id))
            ->orderBy('razon_social')->get(['id', 'razon_social']);
        $sedes = Sede::query()->whereIn('empresa_id', $empresas->modelKeys())
            ->where(fn ($query) => $query->where('activo', true)->orWhere('id', $edicion->sede_id))
            ->orderBy('nombre')->get(['id', 'empresa_id', 'nombre']);
        $cargos = Cargo::query()->with(['area:id,nombre', 'departamento:id,nombre'])
            ->where(fn ($query) => $query->where('activo', true)->orWhere('id', $edicion->cargo_id))
            ->orderBy('nombre')->get(['id', 'area_id', 'departamento_id', 'nombre']);
        $supervisores = Asignacion::query()->with(['empleado:id,nombres,apellidos', 'cargo:id,nombre', 'sede:id,nombre'])
            ->whereIn('empresa_id', $empresas->modelKeys())
            ->where(fn ($query) => $query
                ->where(fn ($activas) => $activas->where('activo', true)->where('empleado_id', '<>', $empleado->id)
                    ->whereHas('empleado', fn ($persona) => $persona->where('activo', true)))
                ->orWhere('id', $edicion->supervisor_asignacion_id))
            ->orderBy('id')->get(['id', 'empleado_id', 'empresa_id', 'cargo_id', 'sede_id', 'fecha_inicio', 'fecha_fin', 'activo']);

        $datos = compact('empleado', 'edicion', 'empresas', 'sedes', 'cargos', 'supervisores');

        return $request->header('HX-Target') === 'asignacion-panel'
            ? view('organizacion::asignaciones.drawer', $datos)
            : $this->perfilAsignaciones($empleado, $datos);
    }
}
