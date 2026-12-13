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
use Modules\Organizacion\Http\Requests\MarcaRequest;
use Modules\Organizacion\Models\Marca;
use Modules\Organizacion\Support\ImageStorage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MarcaController
{
    public function __construct(private readonly ImageStorage $logos) {}

    public function index(Request $request): Response
    {
        $buscar = $request->query('buscar');
        $buscar = is_string($buscar) ? str($buscar)->trim()->limit(100, '')->toString() : '';
        $estado = $request->query('estado');

        if (! in_array($estado, ['activa', 'inactiva'], true)) {
            $estado = '';
        }

        $marcas = Marca::query()
            ->when($buscar !== '', fn (Builder $query) => $query->whereLike('nombre', '%'.$buscar.'%'))
            ->when($estado !== '', fn (Builder $query) => $query->where('activo', $estado === 'activa'))
            ->orderBy('nombre')
            ->orderBy('id')
            ->paginate(10)
            ->appends(['buscar' => $buscar !== '' ? $buscar : null, 'estado' => $estado ?: null]);

        return PanelPage::render($request, 'organizacion::marcas.index', 'organizacion::marcas.content', [
            'marcas' => $marcas,
            'marcasActivas' => Marca::query()->where('activo', true)->count(),
            'marcasTotal' => Marca::query()->count(),
            'buscar' => $buscar,
            'estado' => $estado,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Marca::class);

        return view('organizacion::marcas.form', ['marca' => new Marca(['activo' => true])]);
    }

    public function store(MarcaRequest $request): RedirectResponse
    {
        $this->save(new Marca, $request->validated());

        return to_route('organizacion.marcas.index')->with('marca_status', 'Marca creada correctamente.');
    }

    public function edit(Marca $marca): View
    {
        Gate::authorize('update', $marca);

        return view('organizacion::marcas.form', compact('marca'));
    }

    public function update(MarcaRequest $request, Marca $marca): RedirectResponse
    {
        $this->save($marca, $request->validated());

        return to_route('organizacion.marcas.index')->with('marca_status', 'Marca actualizada correctamente.');
    }

    public function logo(Marca $marca): StreamedResponse
    {
        return $this->logos->response($marca->logo);
    }

    private function save(Marca $marca, array $data): void
    {
        try {
            $this->logos->save($marca, $data, 'organizacion/marcas');
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nombre' => 'Ya existe una marca con este nombre.']);
        }
    }
}
