<section class="organization-overview security-page">
    <a class="user-admin-path" href="{{ route('control-acceso.index') }}" data-panel-open="control-acceso">Control de acceso</a>
    <header class="organization-heading"><h1>Roles</h1><p>Gestiona los permisos y los cargos que utilizan cada rol.</p></header>
    <form class="companies-toolbar" method="GET">
        <input class="companies-control" name="buscar" placeholder="Buscar rol" aria-label="Buscar rol" value="{{ $buscar }}">
        <select class="companies-control" name="estado" aria-label="Estado">
            <option value="">Todos los estados</option>
            @foreach (['activo'=>'Activos','inactivo'=>'Inactivos'] as $valor=>$texto)
                <option value="{{ $valor }}" @selected(request('estado') === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
        <button class="companies-control">Buscar</button>
        @if(auth()->user()->hasRole('admin'))<a class="companies-primary" href="{{ route('control-acceso.roles.create') }}">Nuevo rol</a>@endif
    </form>
    <div class="user-admin-card"><table class="user-admin-table"><thead><tr><th>Rol</th><th>Permisos</th><th>Estado</th><th></th></tr></thead><tbody>
        @foreach ($roles as $rol)
            <tr><td>{{ $rol->nombre ?? str($rol->name)->headline() }}<small>{{ $rol->name }}</small></td>
            <td>{{ $rol->name === 'admin' ? 'Administración del sistema' : $rol->permissions_count }}</td>
            <td>{{ $rol->activo ? 'Activo' : 'Inactivo' }}</td><td><a class="companies-control" href="{{ route('control-acceso.roles.edit',$rol) }}">Gestionar</a></td></tr>
        @endforeach
    </tbody></table>
    @if ($roles->isEmpty())<p>No se encontraron roles.</p>@endif
    {{ $roles->links() }}</div>
</section>
