<?php

namespace Modules\Organizacion\Http\Controllers;

use App\Http\Responses\PanelPage;
use App\Support\AccesoPorAlcance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Organizacion\Http\Requests\EmpresaRequest;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Models\Sede;
use Modules\Organizacion\Support\FechaOperativa;
use Modules\Organizacion\Support\ImageStorage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmpresaController
{
    public function __construct(private readonly ImageStorage $logos) {}

    public function index(Request $request): Response
    {
        $search = $request->query('buscar');
        $search = is_string($search) ? str($search)->trim()->limit(150, '')->toString() : '';
        $estado = $request->query('estado');

        if (! in_array($estado, ['activa', 'inactiva'], true)) {
            $estado = '';
        }

        $hoy = FechaOperativa::hoy()->toDateString();
        $cobertura = Puesto::query()->cubreEmpresa(DB::raw('empresas.id'))->where('puestos.activo', true)->selectRaw('count(*)');
        $acceso = app(AccesoPorAlcance::class);
        $visibles = $acceso->empresas($request->user(), 'organization.empresas.view');
        $general = $acceso->permite($request->user(), 'organization.empresas.view');
        $empresas = (clone $visibles)
            ->withCount(['sedes as sedes_activas_count' => fn (Builder $query) => $query->where('activo', true)])
            ->addSelect([
                'puestos_count' => clone $cobertura,
                'puestos_ocupados_count' => (clone $cobertura)->whereHas('asignaciones',
                    fn (Builder $ocupacion) => $ocupacion->vigentesConEmpleadoActivo($hoy)),
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereLike('razon_social', '%'.$search.'%')
                        ->orWhereLike('nombre_comercial', '%'.$search.'%');

                    $nit = str_replace(['.', '-', ' '], '', $search);
                    if ($nit !== '' && ctype_digit($nit)) {
                        $query->orWhereLike('nit', '%'.$nit.'%');
                    }
                });
            })
            ->when($estado !== '', fn (Builder $query) => $query->where('activa', $estado === 'activa'))
            ->orderBy('razon_social')
            ->orderBy('id')
            ->paginate(10)
            ->appends([
                'buscar' => $search !== '' ? $search : null,
                'estado' => $estado !== '' ? $estado : null,
            ]);

        return PanelPage::render($request, 'organizacion::empresas.index', 'organizacion::empresas.content', [
            'empresas' => $empresas,
            'empresasActivas' => (clone $visibles)->where('activa', true)->count(),
            'sedesTotal' => Sede::query()->whereIn('empresa_id', (clone $visibles)->select('id'))->count(),
            'marcasRelacionadas' => DB::table('sede_marca')->whereIn('sede_id', Sede::query()->whereIn('empresa_id', (clone $visibles)->select('id'))->select('id'))->where('activo', true)->distinct()->count('marca_id'),
            'empleadosAsignados' => $general ? Empleado::query()->whereHas('asignaciones', fn ($query) => $query->vigentesConEmpleadoActivo(FechaOperativa::hoy()->toDateString()))->count() : '—',
            'buscar' => $search,
            'estado' => $estado,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Empresa::class);

        return view('organizacion::empresas.form', ['empresa' => new Empresa(['activa' => true])]);
    }

    public function store(EmpresaRequest $request): RedirectResponse
    {
        $this->save(new Empresa, $request->validated());

        return to_route('organizacion.empresas.index')->with('empresa_status', 'Empresa creada correctamente.');
    }

    public function edit(Empresa $empresa): View
    {
        Gate::authorize('update', $empresa);

        return view('organizacion::empresas.form', compact('empresa'));
    }

    public function update(EmpresaRequest $request, Empresa $empresa): RedirectResponse
    {
        $this->save($empresa, $request->validated());

        return to_route('organizacion.empresas.index')->with('empresa_status', 'Empresa actualizada correctamente.');
    }

    public function logo(Empresa $empresa): StreamedResponse
    {
        return $this->logos->response($empresa->logo);
    }

    private function save(Empresa $empresa, array $data): void
    {
        try {
            $this->logos->save($empresa, $data, 'organizacion/empresas');
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nit' => 'Ya existe una empresa con este NIT.']);
        }
    }
}
