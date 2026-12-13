<?php

namespace App\Http\Controllers;

use App\Http\Responses\PanelPage;
use App\Models\User;
use App\Support\GestionCuenta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Password as Broker;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Support\AccesoEmpleado;
use Modules\Organizacion\Support\FechaOperativa;

final class UsuarioController
{
    public function __construct(
        private readonly GestionCuenta $cuentas,
        private readonly AccesoEmpleado $accesoEmpleado,
    ) {}

    public function index(Request $request): Response
    {
        $buscar = $request->query('buscar');
        $buscar = is_string($buscar) ? str($buscar)->squish()->limit(120, '')->toString() : '';
        $filtro = $request->query('filtro');
        $filtro = in_array($filtro, ['activos', 'bloqueados', 'sin-vincular'], true) ? $filtro : '';
        $hoy = FechaOperativa::hoy()->toDateString();
        $gestionables = User::query()->gestionables();
        $usuarios = (clone $gestionables)
            ->with(['empleado.asignaciones' => fn ($asignaciones) => $asignaciones
                ->vigentesConEmpleadoActivo($hoy)->with(['puesto.cargo', 'puesto.sede', 'puesto.empresa'])
                ->orderByDesc('principal')->orderByDesc('fecha_inicio')->orderByDesc('id')])
            ->when($buscar !== '', fn (Builder $query) => $query->where(
                fn (Builder $nombre) => $nombre->whereLike('name', '%'.$buscar.'%')->orWhereLike('email', '%'.$buscar.'%')
            ))
            ->when($filtro === 'activos', fn (Builder $query) => $query->whereNull('acceso_bloqueado_en'))
            ->when($filtro === 'bloqueados', fn (Builder $query) => $query->whereNotNull('acceso_bloqueado_en'))
            ->when($filtro === 'sin-vincular', fn (Builder $query) => $query->whereDoesntHave('empleado'))
            ->orderBy('name')->orderBy('id')->paginate(12)->withQueryString();
        $stats = [
            ['organization', 'Total usuarios', (clone $gestionables)->count()],
            ['user-check', 'Activos', (clone $gestionables)->whereNull('acceso_bloqueado_en')->count()],
            ['user-blocked', 'Bloqueados', (clone $gestionables)->whereNotNull('acceso_bloqueado_en')->count()],
            ['unlink', 'Sin vincular', (clone $gestionables)->whereDoesntHave('empleado')->count()],
        ];

        return PanelPage::render($request, 'control-acceso.usuarios.index', 'control-acceso.usuarios.content',
            compact('usuarios', 'buscar', 'filtro', 'stats'));
    }

    public function create(): View
    {
        return view('control-acceso.usuarios.create', ['empleados' => $this->empleadosDisponibles()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'empleado_id' => ['nullable', 'integer', 'exists:empleados,id'],
            'sin_empleado' => ['sometimes', 'accepted'],
        ]);
        $empleadoId = $datos['empleado_id'] ?? null;
        if ($empleadoId === null && ! $request->boolean('sin_empleado')) {
            throw ValidationException::withMessages(['empleado_id' => 'Selecciona un empleado o confirma que es una cuenta sin vínculo laboral.']);
        }

        $usuario = $empleadoId === null
            ? $this->cuentas->crear($datos)
            : $this->accesoEmpleado->crear(Empleado::findOrFail($empleadoId), $datos);

        return $this->volver($usuario, 'Usuario creado.');
    }

    public function show(User $usuario): View
    {
        $usuario->load(['empleado', 'bloqueadoPor:id,name']);

        return view('control-acceso.usuarios.show', [
            'usuario' => $usuario,
            'empleados' => $usuario->empleado ? collect() : $this->empleadosDisponibles(),
        ]);
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        $datos = $request->validate(['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255']]);
        $this->cuentas->actualizar($usuario, $datos);

        return $this->volver($usuario, 'Datos de acceso actualizados.');
    }

    public function link(Request $request, User $usuario): RedirectResponse
    {
        $datos = $request->validate(['empleado_id' => ['required', 'integer', 'exists:empleados,id']]);
        $this->accesoEmpleado->vincularUsuario(Empleado::findOrFail($datos['empleado_id']), $usuario);

        return $this->volver($usuario, 'Empleado vinculado.');
    }

    public function block(Request $request, User $usuario): RedirectResponse
    {
        $datos = $request->validate(['motivo_bloqueo' => ['required', 'string', 'max:1000']]);
        $this->cuentas->bloquear($usuario, $datos['motivo_bloqueo']);

        return $this->volver($usuario, 'Acceso bloqueado y sesiones revocadas.');
    }

    public function enable(User $usuario): RedirectResponse
    {
        $this->cuentas->habilitar($usuario);

        return $this->volver($usuario, 'Acceso habilitado.');
    }

    public function resetPassword(User $usuario): RedirectResponse
    {
        if (config('mail.default') === 'log') {
            throw ValidationException::withMessages(['cuenta' => 'Configura un transporte de correo para enviar enlaces de recuperación. Este entorno solo registra correos.']);
        }

        $estado = Broker::sendResetLink(['email' => $usuario->email]);
        if ($estado !== Broker::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['cuenta' => __($estado)]);
        }

        return $this->volver($usuario, 'Enlace de recuperación enviado al correo del usuario.');
    }

    private function empleadosDisponibles(): Collection
    {
        return Empleado::query()->where('activo', true)->whereNull('user_id')->orderBy('apellidos')
            ->orderBy('nombres')->get(['id', 'nombres', 'apellidos', 'numero_documento']);
    }

    private function volver(User $usuario, string $mensaje): RedirectResponse
    {
        return to_route('control-acceso.usuarios.show', $usuario)->with('usuario_status', $mensaje);
    }
}
