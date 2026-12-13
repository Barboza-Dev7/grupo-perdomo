<?php

namespace Modules\Organizacion\Http\Controllers;

use App\Http\Responses\PanelPage;
use App\Support\AccesoPorAlcance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Organizacion\Http\Requests\SedeRequest;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Models\Sede;
use Modules\Organizacion\Support\FechaOperativa;
use Modules\Organizacion\Support\ImageStorage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SedeController
{
    public function __construct(private readonly ImageStorage $imagenes) {}

    public function index(Request $request): Response
    {
        $buscar = $request->query('buscar');
        $buscar = is_string($buscar) ? str($buscar)->trim()->limit(150, '')->toString() : '';
        $estado = $request->query('estado');

        if (! in_array($estado, ['activa', 'inactiva'], true)) {
            $estado = '';
        }

        $visibles = app(AccesoPorAlcance::class)->sedes($request->user(), 'organization.sedes.view');
        $sedes = (clone $visibles)
            ->with('empresa:id,razon_social')
            ->when($buscar !== '', function (Builder $query) use ($buscar): void {
                $pattern = '%'.$buscar.'%';

                $query->where(function (Builder $query) use ($pattern): void {
                    $query->whereLike('nombre', $pattern)
                        ->orWhereLike('departamento', $pattern)
                        ->orWhereLike('ciudad', $pattern)
                        ->orWhereHas('empresa', fn (Builder $empresa) => $empresa->whereLike('razon_social', $pattern));
                });
            })
            ->when($estado !== '', fn (Builder $query) => $query->where('activo', $estado === 'activa'))
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate(10)
            ->appends(['buscar' => $buscar !== '' ? $buscar : null, 'estado' => $estado !== '' ? $estado : null]);

        return PanelPage::render($request, 'organizacion::sedes.index', 'organizacion::sedes.content', [
            'sedes' => $sedes,
            'sedesTotal' => (clone $visibles)->count(),
            'sedesActivas' => (clone $visibles)->where('activo', true)->count(),
            'buscar' => $buscar,
            'estado' => $estado,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Sede::class);

        return $this->form(new Sede(['activo' => true]));
    }

    public function store(SedeRequest $request): RedirectResponse
    {
        $this->imagenes->save(new Sede, $request->validated(), 'organizacion/sedes', 'foto');

        return to_route('organizacion.sedes.index')->with('sede_status', 'Sede creada correctamente.');
    }

    public function show(Request $request, Sede $sede): Response
    {
        $sede->loadMissing('empresa:id,razon_social');

        return PanelPage::render($request, 'organizacion::sedes.show', 'organizacion::sedes.detail', compact('sede'));
    }

    public function personal(Request $request, Sede $sede): Response
    {
        $sede->loadMissing('empresa:id,razon_social');
        $hoy = FechaOperativa::hoy()->toDateString();
        $puestos = Puesto::query()->cubreSede($sede)->where('activo', true)
            ->with(['cargo.area', 'cargo.departamento', 'asignaciones' => fn ($query) => $query->vigentesConEmpleadoActivo($hoy)->with('empleado')])
            ->orderBy('nombre')->get();
        $ocupados = $puestos->filter(fn ($puesto) => $puesto->asignaciones->isNotEmpty());
        $personalUnico = $ocupados->flatMap(fn ($puesto) => $puesto->asignaciones->pluck('empleado_id'))->unique()->count();
        $personalConSedeBase = $ocupados->where('sede_id', $sede->id)
            ->flatMap(fn ($puesto) => $puesto->asignaciones->pluck('empleado_id'))->unique()->count();
        $distribucion = [
            'Áreas' => $ocupados->countBy(fn ($puesto) => $puesto->cargo->area->nombre),
            'Departamentos' => $ocupados->countBy(fn ($puesto) => $puesto->cargo->departamento?->nombre ?? 'Sin departamento'),
            'Cargos' => $ocupados->countBy(fn ($puesto) => $puesto->cargo->nombre),
        ];
        $datos = ['personal' => true] + compact('sede', 'puestos', 'ocupados', 'personalUnico', 'personalConSedeBase', 'distribucion');

        return PanelPage::render($request, 'organizacion::sedes.show', 'organizacion::sedes.detail', $datos);
    }

    public function edit(Sede $sede): View
    {
        Gate::authorize('update', $sede);

        return $this->form($sede);
    }

    public function update(SedeRequest $request, Sede $sede): RedirectResponse
    {
        $datos = $request->validated();
        $mensaje = 'Esta sede tiene puestos registrados. Para un traslado, registra la sede en la empresa de destino y conserva el historial en la sede actual.';

        if ((int) $datos['empresa_id'] !== (int) $sede->empresa_id
            && ($sede->puestos()->exists() || DB::table('puesto_sede')->where('sede_id', $sede->id)->exists())) {
            throw ValidationException::withMessages(['empresa_id' => $mensaje]);
        }

        try {
            $this->imagenes->save($sede, $datos, 'organizacion/sedes', 'foto');
        } catch (QueryException $exception) {
            if (! str_contains($exception->getMessage(), 'puestos_sede_empresa_foreign')
                && ! str_contains($exception->getMessage(), 'puesto_sede_empresa_id_sede_id_foreign')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['empresa_id' => $mensaje]);
        }

        return to_route('organizacion.sedes.index')->with('sede_status', 'Sede actualizada correctamente.');
    }

    public function foto(Sede $sede): StreamedResponse
    {
        return $this->imagenes->response($sede->foto);
    }

    private function form(Sede $sede): View
    {
        $usuario = request()->user();
        $permiso = $sede->exists ? 'organization.sedes.update' : 'organization.sedes.create';
        $empresas = Empresa::query()->orderBy('razon_social')->get(['id', 'razon_social'])
            ->filter(fn ($empresa) => ($sede->exists && $empresa->id === $sede->empresa_id)
                || app(AccesoPorAlcance::class)->permite($usuario, $permiso, $empresa->id));

        return view('organizacion::sedes.form', [
            'sede' => $sede,
            'empresas' => $empresas,
        ]);
    }
}
