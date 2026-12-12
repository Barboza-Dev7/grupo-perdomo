<section class="organization-overview security-page">
    <a class="user-admin-path" href="{{ route('control-acceso.index') }}" data-panel-open="control-acceso">Control de acceso</a>
    <header class="organization-heading"><h1>Autorizaciones</h1><p>Concede acceso por rol, ubicación y período de vigencia.</p></header>
    @include('control-acceso.security-feedback')
    <form class="companies-toolbar" method="GET" action="{{ route('control-acceso.autorizaciones.index') }}">
        <input class="companies-control" type="search" name="buscar" maxlength="100" value="{{ request('buscar') }}" aria-label="Buscar una cuenta" placeholder="Buscar cuenta por nombre o correo">
        <label>Cuenta <select class="companies-control" name="usuario"><option value="">Todas las cuentas</option>
            @foreach ($usuarios as $u)<option value="{{ $u->id }}" @selected($usuario?->id === $u->id)>{{ $u->name }} · {{ $u->email }}</option>@endforeach
        </select></label><button class="companies-control">Consultar</button>
    </form>
    @if (auth()->user()->hasRole('admin') && $usuario && !$usuario->accesoBloqueado())
        <div class="user-admin-card"><h2>Roles sugeridos para {{ $usuario->name }}</h2>
        @forelse ($asignaciones as $a)
            <h3>{{ $a->puesto->nombre }}</h3>
            @php($mapa = app(\Modules\Organizacion\Support\CoberturaPuesto::class)->mapa($a->puesto))
            <p>{{ $mapa === null ? 'Todo el grupo' : collect($mapa)->map(fn ($ids,$empresa) => ($empresas->find($empresa)?->razon_social ?? 'Empresa inactiva').' · '.($ids === null ? 'Todas sus sedes' : $sedes->whereIn('id',$ids)->pluck('nombre')->join(', ')))->join(' / ') }}</p>
            @php($nivelPuesto = $mapa === null ? 3 : (in_array(null, $mapa, true) ? 2 : 1))
            @forelse ($a->puesto->cargo->rolesPredeterminados as $rol)
                <form method="POST" action="{{ route('control-acceso.autorizaciones.store') }}" class="companies-toolbar">@csrf
                    <input type="hidden" name="user_id" value="{{ $usuario->id }}"><input type="hidden" name="role_id" value="{{ $rol->id }}">
                    <input type="hidden" name="asignacion_id" value="{{ $a->id }}"><input type="hidden" name="alcance" value="puesto">
                    <input type="hidden" name="inicio" value="{{ \Modules\Organizacion\Support\FechaOperativa::hoy()->toDateString() }}">
                    <span>{{ $rol->nombre ?? $rol->name }}</span>
                    @include('control-acceso.autorizaciones.alcance-permisos', ['permisos' => $rol->permissions, 'nivel' => $nivelPuesto])
                    <button class="companies-control">Aprobar para esta asignación</button>
                </form>
            @empty<p>El cargo aún no tiene roles predeterminados.</p>@endforelse
        @empty<p>Sin asignaciones laborales vigentes.</p>@endforelse</div>
        <form class="user-admin-card security-form" method="POST" action="{{ route('control-acceso.autorizaciones.store') }}" x-data="{ rol: @js(is_scalar(old('role_id')) ? (string) old('role_id') : ''), alcance: '{{ in_array(old('alcance'),['empresas','global']) ? old('alcance') : 'sedes' }}' }">
            @csrf <input type="hidden" name="user_id" value="{{ $usuario->id }}">
            <h2>Autorización adicional</h2>
            <label>Rol <select name="role_id" x-model="rol" required><option value="">Seleccionar rol</option>@foreach ($roles as $rol)<option value="{{ $rol->id }}" @selected(old('role_id') == $rol->id)>{{ $rol->nombre ?? $rol->name }}</option>@endforeach</select></label>

            <label>Alcance <select name="alcance" x-model="alcance"><option value="sedes">Sedes seleccionadas</option><option value="empresas">Empresas y todas sus sedes</option><option value="global">Todo el grupo</option></select></label>
            @foreach ($roles as $opcion)
                <div x-cloak x-show="rol === '{{ $opcion->id }}'">
                    @foreach (['sedes' => 1, 'empresas' => 2, 'global' => 3] as $tipo => $nivel)
                        <div x-show="alcance === '{{ $tipo }}'">
                            @include('control-acceso.autorizaciones.alcance-permisos', ['permisos' => $opcion->permissions, 'nivel' => $nivel])
                        </div>
                    @endforeach
                </div>
            @endforeach
            <div class="security-options" x-show="alcance === 'sedes'">@foreach ($sedes as $s)<label><input type="checkbox" name="sedes[]" value="{{ $s->id }}" @checked(in_array($s->id,old('sedes',[])))> {{ $s->nombre }} · {{ $empresas->find($s->empresa_id)?->razon_social }}</label>@endforeach</div>
            <div class="security-options" x-show="alcance === 'empresas'">@foreach ($empresas as $e)<label><input type="checkbox" name="empresas[]" value="{{ $e->id }}" @checked(in_array($e->id,old('empresas',[])))> {{ $e->razon_social }}</label>@endforeach</div>
            <label>Desde <input required type="date" name="inicio" value="{{ old('inicio',\Modules\Organizacion\Support\FechaOperativa::hoy()->toDateString()) }}"></label>
            <label>Hasta (opcional) <input type="date" name="fin" value="{{ old('fin') }}"></label>
            <button class="companies-primary">Conceder autorización</button>
        </form>
    @endif
    <div class="user-admin-card"><h2>Autorizaciones registradas</h2><table class="user-admin-table"><thead><tr><th>Cuenta y rol</th><th>Alcance y origen</th><th>Vigencia</th><th></th></tr></thead><tbody>
        @foreach ($registros as $a)<tr><td>{{ $a->usuario->name }}<small>{{ $a->rol->nombre ?? $a->rol->name }}</small></td>
            <td>{{ $a->sede?->nombre ?? $a->empresa?->razon_social ?? 'Todo el grupo' }}<small>{{ $a->asignacion?->puesto->nombre ?? 'Manual' }}</small></td><td>{{ $a->inicio }} — {{ $a->fin ?? 'Indefinida' }}</td>
            <td>@if ($a->revocada_en)Revocada @elseif(auth()->user()->hasRole('admin'))<form method="POST" action="{{ route('control-acceso.autorizaciones.revoke',$a) }}">@csrf @method('PATCH')<button class="companies-control">Revocar</button></form>@endif</td></tr>@endforeach
    </tbody></table>@if ($registros->isEmpty())<p>Sin autorizaciones registradas.</p>@endif {{ $registros->links() }}</div>
</section>
