<x-app-layout>
<x-slot:title>Roles</x-slot:title>
<section class="organization-overview security-page">
    <a class="user-admin-path" href="{{ route('control-acceso.roles.index') }}">Volver a Roles</a>
    <header class="organization-heading"><h1>{{ $rol->exists ? ($rol->nombre ?? str($rol->name)->headline()) : 'Nuevo rol' }}</h1>
        <p>{{ $rol->exists ? $rol->name : 'Selecciona los permisos y los cargos para los que se sugerirá este rol.' }}</p></header>
    @include('control-acceso.security-feedback')
    @if ($rol->name === 'admin')
        <p>Rol protegido de administración del sistema.</p>
        @can('access.authorizations.view')
            <div class="user-admin-card"><h2>Administradores del sistema</h2>
                {{ \App\Models\User::role('admin','web')->orderBy('name')->pluck('name')->join(', ') ?: 'Sin cuentas' }}
            </div>
        @endcan
    @elseif(!auth()->user()->hasRole('admin'))
        <p>{{ $rol->descripcion }}</p><h2>Permisos del rol</h2><ul>@foreach ($rol->permissions as $permiso)<li>{{ $permiso->nombre_visible }}</li>@endforeach</ul>
    @else
        @if ($rol->exists)<a class="companies-control" href="{{ route('control-acceso.roles.create',['copiar'=>$rol->id]) }}">Duplicar rol</a>@endif
        @php($seleccionInicial = array_map('intval', session()->hasOldInput() ? (array) old('permisos',[]) : $seleccion))
        <form class="user-admin-card security-form" x-data="{
            seleccion: @js($seleccionInicial),
            todos(ids) { return ids.every(id => this.seleccion.includes(id)) },
            alternar(ids) { this.seleccion = this.todos(ids) ? this.seleccion.filter(id => !ids.includes(id)) : [...new Set([...this.seleccion, ...ids])] }
        }" method="POST" action="{{ $rol->exists ? route('control-acceso.roles.update',$rol) : route('control-acceso.roles.store') }}">
            @csrf
            @if ($rol->exists) @method('PATCH') <input type="hidden" name="revision" value="{{ $rol->revision }}"> @endif
            <label>Nombre <input required name="nombre" maxlength="150" value="{{ old('nombre',$rol->nombre ?? ($rol->exists ? str($rol->name)->headline() : '')) }}"></label>
            <label>Descripción <textarea name="descripcion" maxlength="2000">{{ old('descripcion',$origen->descripcion) }}</textarea></label>
            <label>Estado <select name="activo"><option value="1">Activo</option><option value="0" @selected(!old('activo',$rol->activo ?? true))>Inactivo</option></select></label>
            <h2>Permisos del rol</h2>
            <p x-cloak x-text="seleccion.length + ' seleccionados'"></p>
            @foreach ($permisos as $modulo=>$grupos)
                <h3>{{ config("permisos.$modulo.nombre",$modulo) }}</h3>
                @php($idsModulo = $grupos->collapse()->pluck('id')->values()->all())
                <button x-cloak class="companies-control" type="button" @click="alternar(@js($idsModulo))" x-text="todos(@js($idsModulo)) ? 'Quitar selección del módulo' : 'Seleccionar módulo'"></button>
                @foreach ($grupos as $grupo=>$acciones)
                    <details><summary>{{ config("permisos.$modulo.grupos.$grupo.nombre",$grupo) }} · {{ $acciones->count() }}</summary>
                    @php($idsGrupo = $acciones->pluck('id')->values()->all())
                    <button x-cloak class="companies-control" type="button" @click="alternar(@js($idsGrupo))" x-text="todos(@js($idsGrupo)) ? 'Quitar selección del grupo' : 'Seleccionar grupo'"></button>
                    <div class="security-options">@foreach ($acciones as $accion)
                        <label><input type="checkbox" x-model.number="seleccion" name="permisos[]" value="{{ $accion->id }}" @checked(in_array($accion->id,session()->hasOldInput() ? (array) old('permisos',[]) : $seleccion))> {{ $accion->nombre_visible }}</label>
                    @endforeach</div></details>
                @endforeach
            @endforeach
            <details><summary>Cargos con este rol predeterminado</summary><div class="security-options">
                @foreach ($cargos as $cargo)<label><input type="checkbox" name="cargos[]" value="{{ $cargo->id }}" @checked(in_array($cargo->id,session()->hasOldInput() ? (array) old('cargos',[]) : $predeterminados))> {{ $cargo->nombre }}</label>@endforeach
            </div></details>
            <button class="companies-primary">Guardar rol</button>
        </form>
    @endif
    @if ($rol->exists)
        @can('access.authorizations.view')<details class="user-admin-card"><summary>Autorizaciones registradas</summary>
            @forelse ($usuarios as $a)<p>{{ $a->usuario->name }} · {{ $a->sede?->nombre ?? $a->empresa?->razon_social ?? 'Grupo completo' }} · {{ $a->inicio }} — {{ $a->fin ?? 'Indefinida' }} {{ $a->revocada_en ? '· Revocada' : '' }}</p>
            @empty<p>Sin autorizaciones registradas.</p>@endforelse {{ $usuarios->links() }}
        </details>
        @endcan
        <details class="user-admin-card"><summary>Historial del rol</summary>
            @forelse ($historial as $evento)<details><summary>{{ $evento->created_at }} · {{ $evento->name }}</summary>
                @foreach (json_decode($evento->cambios,true) as $momento=>$datos)
                    @if ($datos)<p><strong>{{ ucfirst($momento) }}</strong> · {{ $datos['nombre'] }} · {{ $datos['activo'] ? 'Activo' : 'Inactivo' }}</p><p>{{ $datos['descripcion'] }}</p><p>{{ implode(', ',$datos['permisos']) }}</p><p>Cargos (ID) {{ implode(', ',$datos['cargos']) ?: '—' }}</p>@endif
                @endforeach
            </details>@empty<p>Sin cambios registrados.</p>@endforelse {{ $historial->links() }}
        </details>
    @endif
</section>
</x-app-layout>
