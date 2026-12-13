<?php

namespace App\Http\Controllers;

use App\Http\Responses\PanelPage;
use App\Models\Autorizacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Organizacion\Models\Cargo;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class RolController
{
    public function index(Request $request)
    {
        $buscar = $request->string('buscar')->trim()->limit(100, '')->value();
        $roles = Role::where('guard_name', 'web')->withCount('permissions')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q->whereLike('name', "%$buscar%")->orWhereLike('nombre', "%$buscar%")))
            ->when(in_array($request->query('estado'), ['activo', 'inactivo'], true), fn ($q) => $q->where('activo', $request->query('estado') === 'activo'))
            ->orderBy('name')->paginate(15)->withQueryString();

        return PanelPage::render($request, 'control-acceso.roles.index', 'control-acceso.roles.content', compact('roles', 'buscar'));
    }

    public function form(Request $request, ?Role $rol = null)
    {
        $rol ??= new Role;
        abort_if($rol->exists && $rol->guard_name !== 'web', 404);
        $origen = ! $rol->exists && $request->filled('copiar')
            ? Role::where('guard_name', 'web')->where('name', '!=', 'admin')->findOrFail($request->integer('copiar')) : $rol;
        $seleccion = $origen->exists ? $origen->permissions()->pluck('permissions.id')->all() : [];
        $permisos = Permission::where('guard_name', 'web')->whereNotNull('modulo')->orderBy('id')->get()->groupBy(['modulo', 'grupo']);
        $cargos = Cargo::orderBy('nombre')->get(['id', 'nombre']);
        $predeterminados = DB::table('cargo_rol')->where('role_id', $rol->id)->pluck('cargo_id')->all();
        $historial = DB::table('rol_eventos')->join('users', 'users.id', '=', 'rol_eventos.user_id')
            ->where('role_id', $rol->id)->orderByDesc('rol_eventos.id')->paginate(12,['users.name', 'rol_eventos.created_at', 'cambios'],'historial')->withQueryString();
        $usuarios = Autorizacion::where('role_id', $rol->id)->with(['usuario', 'empresa', 'sede'])->latest('id')->paginate(15);

        return view('control-acceso.roles.form', compact('rol', 'origen', 'seleccion', 'permisos', 'cargos', 'predeterminados', 'historial', 'usuarios'));
    }

    public function save(Request $request, ?Role $rol = null)
    {
        abort_if($rol && ($rol->guard_name !== 'web' || $rol->name === 'admin'), 403);
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'], 'descripcion' => ['nullable', 'string', 'max:2000'],
            'activo' => ['required', 'boolean'], 'revision' => [$rol ? 'required' : 'nullable', 'integer'],
            'permisos' => ['sometimes', 'array'], 'permisos.*' => ['integer', 'distinct', Rule::exists('permissions', 'id')->where('guard_name', 'web')->whereNotNull('modulo')],
            'cargos' => ['sometimes', 'array'], 'cargos.*' => ['integer', 'distinct', 'exists:cargos,id'],
        ]);
        $rol = DB::transaction(function () use ($request, $datos, $rol) {
            if ($rol) {
                $rol = Role::lockForUpdate()->findOrFail($rol->id);
                if ($rol->revision != $datos['revision']) {
                    throw ValidationException::withMessages(['revision' => 'Otro administrador modificó el rol. Recarga su ficha.']);
                }
            } else {
                $clave = Str::slug($datos['nombre'], '_');
                if (DB::getDriverName() === 'pgsql') {
                    DB::select('SELECT pg_advisory_xact_lock(hashtext(?))',['rol.web.'.$clave]);
                }
                validator(['clave' => $clave], ['clave' => ['required', Rule::notIn(['admin']), Rule::unique('roles', 'name')->where('guard_name', 'web')]])->validate();
                $rol = new Role(['name' => $clave, 'guard_name' => 'web']);
            }
            $previo = $rol->exists ? $this->resumen($rol) : null;
            $rol->forceFill(['nombre' => $datos['nombre'], 'descripcion' => $datos['descripcion'] ?? null,
                'activo' => $datos['activo'], 'revision' => ($rol->revision ?? 0) + 1])->save();
            $rol->syncPermissions(array_map('intval', $datos['permisos'] ?? []));
            $cargos = $datos['cargos'] ?? [];
            $quitados = array_diff($previo['cargos'] ?? [],$cargos);
            $autorizacionesRevocadas = Autorizacion::where('role_id',$rol->id)->whereIn('cargo_id',$quitados)->whereNull('revocada_en')
                ->update(['revocada_por'=>$request->user()->id,'revocada_en'=>now()]);
            DB::table('cargo_rol')->where('role_id',$rol->id)->whereIn('cargo_id',$quitados)->delete();
            $nuevos = array_diff($cargos,$previo['cargos'] ?? []);
            if ($nuevos) {
                DB::table('cargo_rol')->insert(array_map(fn ($cargo) => ['role_id'=>$rol->id,'cargo_id'=>$cargo],array_values($nuevos)));
            }
            $actual = $this->resumen($rol);
            $campos = ['nombre', 'activo', 'permisos', 'cargos'];
            $detalle = [];
            foreach ($campos as $campo) {
                if (($previo[$campo] ?? null) !== $actual[$campo]) {
                    $detalle[$campo] = ['Antes' => $previo[$campo] ?? null, 'Después' => $actual[$campo]];
                }
            }
            if ($previo && $previo['descripcion'] !== $actual['descripcion']) {
                $detalle['Descripción'] = 'Actualizada';
            }
            if ($autorizacionesRevocadas > 0) {
                $detalle['Autorizaciones revocadas al desvincular cargos'] = $autorizacionesRevocadas;
            }
            if ($detalle !== []) {
                app(\App\Support\ActividadAcceso::class)->registrar($previo ? 'rol.editado' : 'rol.creado', 'rol', $rol->id, $detalle);
            }
            DB::table('rol_eventos')->insert(['role_id' => $rol->id, 'user_id' => $request->user()->id, 'created_at' => now(),
                'cambios' => json_encode(['antes' => $previo, 'despues' => $actual], JSON_THROW_ON_ERROR)]);

            return $rol;
        });

        return to_route('control-acceso.roles.edit', $rol)->with('status', 'Rol guardado.');
    }

    private function resumen(Role $rol): array
    {
        return $rol->only(['nombre', 'descripcion', 'activo']) + [
            'permisos' => $rol->permissions()->orderBy('name')->pluck('name')->all(),
            'cargos' => DB::table('cargo_rol')->where('role_id',$rol->id)->orderBy('cargo_id')->pluck('cargo_id')->all(),
        ];
    }
}
