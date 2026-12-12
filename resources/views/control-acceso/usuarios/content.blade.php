<section class="organization-overview user-admin" aria-labelledby="usuarios-title">
    <nav class="user-admin-path" aria-label="Ubicación en el panel">
        <a href="{{ route('control-acceso.index') }}" data-panel-open="control-acceso">Control de acceso</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Usuarios</span>
    </nav>
    <header class="user-admin-heading">
        <div class="organization-heading">
            <h1 id="usuarios-title">Usuarios</h1>
            <p>Administra las cuentas de acceso a la plataforma.</p>
        </div>
        @can('access.users.create')<a class="companies-primary" href="{{ route('control-acceso.usuarios.create') }}"><x-panel-icon name="plus" /> Nuevo usuario</a>@endcan
    </header>

    <x-panel-stats :stats="$stats" label="Resumen de usuarios" />

    <div class="user-admin-card">
        <form class="user-admin-search" method="GET" action="{{ route('control-acceso.usuarios.index') }}" role="search">
            <x-panel-icon name="search" />
            @if ($filtro !== '')
                <input type="hidden" name="filtro" value="{{ $filtro }}">
            @endif
            <input type="search" name="buscar" maxlength="120" value="{{ $buscar }}" placeholder="Buscar por nombre o correo…" aria-label="Buscar por nombre o correo">
            <button class="companies-control" type="submit">Buscar</button>
        </form>

        <nav class="user-admin-filters" aria-label="Filtrar usuarios">
            @foreach (['' => 'Todos', 'activos' => 'Activos', 'bloqueados' => 'Bloqueados', 'sin-vincular' => 'Sin vincular'] as $valor => $nombre)
                <a href="{{ route('control-acceso.usuarios.index', array_filter(['filtro' => $valor, 'buscar' => $buscar], fn ($dato) => $dato !== '')) }}"
                    @if ($filtro === $valor) aria-current="page" @endif>{{ $nombre }}</a>
            @endforeach
        </nav>

        <div class="user-admin-table-scroll" tabindex="0" role="region" aria-label="Cuentas de usuario">
            <table class="user-admin-table">
                <thead>
                    <tr><th scope="col">Usuario</th><th scope="col">Información laboral</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acción</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $usuario)
                        @php
                            $iniciales = str($usuario->name)->squish()->explode(' ')->take(2)
                                ->map(fn ($palabra) => str($palabra)->substr(0, 1)->upper())->implode('');
                            $puesto = $usuario->empleado?->asignaciones->first()?->puesto;
                        @endphp
                        <tr>
                            <th scope="row">
                                <div class="user-admin-identity">
                                    <span class="organization-icon" aria-hidden="true">{{ $iniciales }}</span>
                                    <div><strong>{{ $usuario->name }}</strong><small>{{ $usuario->email }}</small></div>
                                </div>
                            </th>
                            <td>
                                @if ($puesto)
                                    {{ $puesto->cargo->nombre }}
                                    <small>{{ $puesto->sede?->nombre ?? $puesto->etiquetaCobertura() }}</small>
                                @elseif ($usuario->empleado)
                                    {{ $usuario->empleado->nombreCompleto() }}
                                    <small>{{ $usuario->empleado->activo ? 'Sin asignación vigente' : 'Empleado inactivo' }}</small>
                                @else
                                    Sin empleado vinculado
                                @endif
                            </td>
                            <td><span @class(['user-admin-status', 'is-blocked' => $usuario->accesoBloqueado()])>{{ $usuario->accesoBloqueado() ? 'Bloqueado' : 'Activo' }}</span></td>
                            <td><a class="companies-control" href="{{ route('control-acceso.usuarios.show', $usuario) }}" aria-label="Gestionar a {{ $usuario->name }}">Gestionar</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="user-admin-empty">No se encontraron usuarios.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <footer class="user-admin-pagination">
            <p>Mostrando {{ $usuarios->total() ? $usuarios->firstItem().'–'.$usuarios->lastItem() : '0' }} de {{ $usuarios->total() }} usuarios</p>
            @if ($usuarios->hasPages())
                <nav aria-label="Páginas de usuarios">
                    @if ($usuarios->previousPageUrl())
                        <a class="companies-control" href="{{ $usuarios->previousPageUrl() }}">Anterior</a>
                    @endif
                    @if ($usuarios->nextPageUrl())
                        <a class="companies-control" href="{{ $usuarios->nextPageUrl() }}">Siguiente</a>
                    @endif
                </nav>
            @endif
        </footer>
    </div>
</section>
