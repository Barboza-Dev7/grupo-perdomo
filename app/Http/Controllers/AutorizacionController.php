<?php

namespace App\Http\Controllers;

use App\Http\Responses\PanelPage;
use App\Models\Autorizacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Organizacion\Models\Asignacion;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Sede;
use Modules\Organizacion\Support\CoberturaPuesto;
use Modules\Organizacion\Support\FechaOperativa;
use Spatie\Permission\Models\Role;

final class AutorizacionController
{
    public function index(Request $request)
    {
        $buscar = $request->string('buscar')->trim()->limit(100,'')->value();
        $usuarios = User::query()->gestionables()
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q->whereLike('name',"%$buscar%")->orWhereLike('email',"%$buscar%")))
            ->orderBy('name')->orderBy('id')->limit(40)->get(['id','name','email']);
        $usuario = $request->filled('usuario') ? User::query()->gestionables()->findOrFail($request->integer('usuario')) : null;
        if ($usuario && !$usuarios->contains('id',$usuario->id)) {
            $usuarios->prepend($usuario);
        }
        $registros = Autorizacion::with(['usuario', 'rol', 'empresa', 'sede', 'asignacion.puesto'])
            ->when($usuario, fn ($q) => $q->where('user_id', $usuario->id))->latest('id')->paginate(20)->withQueryString();
        $puedeConceder = $usuario && !$usuario->accesoBloqueado() && $request->user()->hasRole('admin','web');
        $roles = !$puedeConceder ? collect() : Role::where('guard_name', 'web')->where('activo', true)->where('name', '!=', 'admin')->with('permissions:id,name,nombre_visible')->orderBy('name')->get();
        $empresas = !$puedeConceder ? collect() : Empresa::where('activa', true)->orderBy('razon_social')->get();
        $sedes = !$puedeConceder ? collect() : Sede::where('activo', true)->whereHas('empresa', fn ($q) => $q->where('activa', true))->orderBy('nombre')->get();
        $asignaciones = $puedeConceder ? $this->laborales($usuario)->with(['puesto.cargo.rolesPredeterminados.permissions:id,name,nombre_visible', 'puesto.empresasCobertura', 'puesto.sedesCobertura'])->get() : collect();

        return PanelPage::render($request, 'control-acceso.autorizaciones.index', 'control-acceso.autorizaciones.content',
            compact('usuarios', 'usuario', 'registros', 'roles', 'empresas', 'sedes', 'asignaciones'));
    }

    private function laborales(User $usuario)
    {
        return Asignacion::vigentesConEmpleadoActivo(FechaOperativa::hoy()->toDateString())
            ->whereHas('empleado', fn ($q) => $q->where('user_id', $usuario->id))
            ->whereHas('puesto', fn ($q) => $q->habilitados());
    }

    public function store(Request $request, CoberturaPuesto $cobertura)
    {
        $datos = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['required', 'integer'], 'asignacion_id' => ['nullable', 'integer'],
            'inicio' => ['required', 'date_format:Y-m-d'], 'fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:inicio'],
            'alcance' => ['required', Rule::in(['global', 'empresas', 'sedes', 'puesto'])],
            'empresas' => ['required_if:alcance,empresas', 'array'], 'empresas.*' => ['required', 'integer', 'distinct', Rule::exists('empresas', 'id')->where('activa', true)],
            'sedes' => ['required_if:alcance,sedes', 'array'], 'sedes.*' => ['required', 'integer', 'distinct', Rule::exists('sedes', 'id')->where('activo', true)],
        ]);
        DB::transaction(function () use ($datos, $request, $cobertura) {
            $usuario = User::lockForUpdate()->findOrFail($datos['user_id']);
            abort_if($usuario->hasRole('admin', 'web'), 404);
            abort_if($usuario->accesoBloqueado(), 422, 'Cuenta bloqueada.');
            $rol = Role::where('guard_name', 'web')->where('activo', true)->where('name', '!=', 'admin')->lockForUpdate()->findOrFail($datos['role_id']);
            $asignacion = null;
            $mapa = null;
            if ($datos['alcance'] === 'puesto') {
                $asignacion = $this->laborales($usuario)->with(['puesto.empresasCobertura', 'puesto.sedesCobertura'])
                    ->whereHas('puesto.cargo.rolesPredeterminados', fn ($q) => $q->whereKey($rol->id))->findOrFail($datos['asignacion_id'] ?? 0);
                $mapa = $cobertura->mapa($asignacion->puesto);
            } elseif ($datos['alcance'] === 'empresas') {
                $mapa = array_fill_keys($datos['empresas'], null);
            } elseif ($datos['alcance'] === 'sedes') {
                $sedes = Sede::whereKey($datos['sedes'])->where('activo', true)->whereHas('empresa', fn ($q) => $q->where('activa', true))->get();
                if ($sedes->count() !== count($datos['sedes'])) {
                    throw ValidationException::withMessages(['sedes' => 'Comprueba las sedes y sus empresas activas.']);
                }
                $mapa = $sedes->groupBy('empresa_id')->map(fn ($sedes) => $sedes->modelKeys())->all();
            }
            $origenes = $asignacion ? Asignacion::query()
                ->where('empleado_id', $asignacion->empleado_id)->where('puesto_id', $asignacion->puesto_id)
                ->where('fecha_inicio', '<=', $asignacion->fecha_inicio->toDateString())
                ->where(fn ($q) => $q->whereKey($asignacion->continuidad_acceso_id ?? $asignacion->id)
                    ->orWhere('continuidad_acceso_id', $asignacion->continuidad_acceso_id ?? $asignacion->id)) : null;

            $base = ['user_id' => $usuario->id, 'role_id' => $rol->id, 'asignacion_id' => $asignacion?->id,
                'puesto_id' => $asignacion?->puesto_id, 'cargo_id' => $asignacion?->puesto->cargo_id];
            foreach ($mapa ?? [0 => null] as $empresa => $sedes) {
                foreach ($sedes ?? [null] as $sede) {
                    $fila = $base + ['empresa_id' => $empresa ?: null, 'sede_id' => $sede, 'alcance' => $sede ? 'sede' : ($empresa ? 'empresa' : 'global')];
                    $criterios = $fila;
                    if ($origenes) {
                        unset($criterios['asignacion_id']);
                    }
                    $duplicada = Autorizacion::where($criterios)->whereNull('revocada_en')
                        ->when($origenes, fn ($q) => $q->whereIn('asignacion_id', (clone $origenes)->select('id')))
                        ->when($datos['fin'] ?? null, fn ($q, $fin) => $q->where('inicio', '<=', $fin))
                        ->where(fn ($q) => $q->whereNull('fin')->orWhere('fin', '>=', $datos['inicio']))->exists();
                    if ($duplicada && $asignacion) {
                        continue;
                    }
                    if ($duplicada) {
                        throw ValidationException::withMessages(['role_id' => 'Ya existe una autorización del mismo origen y alcance para ese período.']);
                    }
                    $nueva = Autorizacion::create($fila + ['inicio' => $datos['inicio'], 'fin' => $datos['fin'] ?? null, 'otorgada_por' => $request->user()->id]);
                    app(\App\Support\ActividadAcceso::class)->registrar('autorizacion.concedida', 'autorización', $nueva->id,
                        ['Cuenta' => $usuario->id, 'Rol' => $rol->id, 'Alcance' => $fila['alcance'],
                            'Empresa' => $fila['empresa_id'], 'Sede' => $fila['sede_id'], 'Desde' => $nueva->inicio, 'Hasta' => $nueva->fin]);
                }
            }
        });

        return to_route('control-acceso.autorizaciones.index', ['usuario' => $datos['user_id']])->with('status', 'Autorización registrada.');
    }

    public function revoke(Request $request, Autorizacion $autorizacion)
    {
        DB::transaction(function () use ($request, $autorizacion): void {
            if (Autorizacion::whereKey($autorizacion->id)->whereNull('revocada_en')
                ->update(['revocada_en' => now(), 'revocada_por' => $request->user()->id])) {
                app(\App\Support\ActividadAcceso::class)->registrar('autorizacion.revocada', 'autorización', $autorizacion->id,
                    ['Cuenta' => $autorizacion->user_id, 'Rol' => $autorizacion->role_id]);
            }
        });

        return back()->with('status','Autorización revocada.');
    }
}
