<?php

namespace Modules\Organizacion\Http\Controllers;

use App\Http\Responses\PanelPage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Organizacion\Http\Requests\PuestoRequest;
use Modules\Organizacion\Models\Asignacion;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Models\Sede;
use Modules\Organizacion\Support\FechaOperativa;
use Modules\Organizacion\Support\FiltrosPuestos;
use Modules\Organizacion\Support\GuardarPuesto;
use Modules\Organizacion\Support\SupervisorResolver;

class PuestoController
{
    public function index(Request $request, FiltrosPuestos $consulta): Response
    {
        $hoy = FechaOperativa::hoy()->toDateString();
        $filtros = $consulta->leer($request);
        $opciones = $consulta->opciones();
        $buscar = $request->query('buscar');
        $buscar = is_string($buscar) ? str($buscar)->squish()->limit(100, '')->toString() : '';
        $estado = $request->query('estado');
        $estado = in_array($estado, ['activo', 'ocupado', 'vacante', 'inactivo'], true) ? $estado : '';
        $vigentes = fn ($query) => $query->vigentesConEmpleadoActivo($hoy);
        $catalogo = $consulta->aplicar(Puesto::query(), $filtros);
        $activos = (clone $catalogo)->where('activo', true)->count();
        $ocupados = (clone $catalogo)->where('activo', true)->whereHas('asignaciones', $vigentes)->count();
        $inactivos = (clone $catalogo)->where('activo', false)->count();
        $puestos = $catalogo
            ->with(['empresa', 'sede', 'cargo', 'puestoSuperior', 'asignaciones' => fn ($query) => $query->vigentesConEmpleadoActivo($hoy)->with('empleado')])
            ->when($buscar !== '', fn (Builder $query) => $query->where(fn (Builder $busqueda) => $busqueda
                ->whereLike('nombre', '%'.$buscar.'%')
                ->orWhereHas('asignaciones', fn ($ocupacion) => $ocupacion->vigentesConEmpleadoActivo($hoy)
                    ->whereHas('empleado', fn ($empleado) => $empleado
                        ->whereRaw("LOWER(nombres || ' ' || apellidos) LIKE LOWER(?)", ['%'.$buscar.'%'])))))
            ->when($estado === 'activo', fn (Builder $query) => $query->where('activo', true))
            ->when($estado === 'ocupado', fn (Builder $query) => $query->where('activo', true)->whereHas('asignaciones', $vigentes))
            ->when($estado === 'vacante', fn (Builder $query) => $query->where('activo', true)->whereDoesntHave('asignaciones', $vigentes))
            ->when($estado === 'inactivo', fn (Builder $query) => $query->where('activo', false))
            ->orderBy('nombre')->orderBy('id')->paginate(12)->withQueryString();

        return PanelPage::render($request, 'organizacion::puestos.index', 'organizacion::puestos.content',
            compact('puestos', 'activos', 'ocupados', 'inactivos', 'buscar', 'estado', 'filtros', 'opciones'));
    }

    public function create(): View
    {
        Gate::authorize('create', Puesto::class);

        return $this->formulario(new Puesto);
    }

    public function preview(PuestoRequest $request, GuardarPuesto $guardar): JsonResponse
    {
        return response()->json(['nombres' => $guardar->vistaPrevia($request->validated())]);
    }

    public function store(PuestoRequest $request, GuardarPuesto $guardar): RedirectResponse
    {
        $puestos = $guardar(null, $request->validated());

        return to_route('organizacion.puestos.index')->with('puesto_status',
            count($puestos) === 1 ? 'Puesto creado correctamente.' : 'Se crearon '.count($puestos).' puestos.');
    }

    public function show(Request $request, Puesto $puesto, SupervisorResolver $resolver): View
    {
        $seccion = $request->query('seccion');
        $seccion = in_array($seccion, ['ocupacion', 'jerarquia', 'historial'], true) ? $seccion : 'general';
        $resolver->cargar();
        $puesto = $resolver->puestos()->get($puesto->id);
        $ocupacion = $puesto->asignaciones->first();
        $supervision = $resolver->resolver($puesto, $ocupacion?->empleado_id);
        $subordinados = $resolver->subordinados($puesto);
        $ocupaciones = $seccion === 'ocupacion' ? $puesto->asignaciones()->with('empleado')
            ->orderByDesc('fecha_inicio')->orderByDesc('id')->paginate(10)->withQueryString() : null;
        $eventos = $seccion === 'historial' ? $puesto->eventos()->with('usuario')
            ->orderByDesc('id')->paginate(10)->withQueryString() : null;
        $empleados = $seccion === 'ocupacion' && $puesto->activo && Gate::allows('create', Asignacion::class)
            ? Empleado::query()->where('activo', true)->orderBy('apellidos')->get(['id', 'nombres', 'apellidos'])
            : collect();

        return view('organizacion::puestos.show', compact('puesto', 'seccion', 'ocupacion', 'supervision', 'subordinados', 'ocupaciones', 'eventos', 'empleados'));
    }

    public function asignar(Request $request, Puesto $puesto): RedirectResponse
    {
        Gate::authorize('create', Asignacion::class);
        $datos = $request->validate(['empleado_id' => ['required', 'integer', 'exists:empleados,id']]);

        return to_route('organizacion.empleados.asignaciones.create', ['empleado' => $datos['empleado_id'], 'puesto' => $puesto]);
    }

    public function edit(Puesto $puesto): View
    {
        Gate::authorize('update', $puesto);

        return $this->formulario($puesto);
    }

    public function update(PuestoRequest $request, Puesto $puesto, GuardarPuesto $guardar): RedirectResponse
    {
        $guardar($puesto, $request->validated());

        return to_route('organizacion.puestos.show', $puesto)->with('puesto_status', 'Puesto actualizado correctamente.');
    }

    private function formulario(Puesto $puesto): View
    {
        $puesto->loadMissing(['empresasCobertura', 'sedesCobertura']);
        $empresas = Empresa::query()->where(fn ($query) => $query->where('activa', true)
            ->orWhere('id', $puesto->empresa_id)->orWhereIn('id', $puesto->empresasCobertura->modelKeys()))
            ->orderBy('razon_social')->get(['id', 'razon_social']);
        $sedes = Sede::query()->with(['areas' => fn ($query) => $query->where('sede_area.activo', true)->select('areas.id')])
            ->whereIn('empresa_id', $empresas->modelKeys())->where(fn ($query) => $query->where('activo', true)
            ->orWhere('id', $puesto->sede_id)->orWhereIn('id', $puesto->sedesCobertura->modelKeys()))
            ->orderBy('nombre')->get(['id', 'empresa_id', 'nombre']);
        $cargos = Cargo::query()->with(['area:id,nombre', 'departamento:id,nombre'])
            ->where(fn ($query) => $query->where(fn ($catalogo) => $catalogo->habilitados())->orWhere('id', $puesto->cargo_id))
            ->orderBy('nombre')->get(['id', 'area_id', 'departamento_id', 'nombre']);
        $superiores = Puesto::query()->with(['empresa', 'empresasCobertura', 'sedesCobertura'])
            ->where(fn (Builder $query) => $query->where('activo', true)->orWhere('id', $puesto->puesto_superior_id))
            ->when($puesto->exists, fn (Builder $query) => $query->whereKeyNot($puesto->id))
            ->orderBy('nombre')->get();

        return view('organizacion::puestos.form', compact('puesto', 'empresas', 'sedes', 'cargos', 'superiores'));
    }
}
