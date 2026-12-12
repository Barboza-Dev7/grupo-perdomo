<section class="organization-overview permissions-catalog" aria-labelledby="permisos-title">
    <nav class="user-admin-path" aria-label="Ubicación en el panel">
        <a href="{{ route('control-acceso.index') }}" data-panel-open="control-acceso">Control de acceso</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">Permisos</span>
    </nav>

    <header class="organization-heading">
        <h1 id="permisos-title">Permisos</h1>
        <p>Consulta las acciones que se pueden autorizar en el sistema.</p>
    </header>

    <x-panel-stats :stats="$stats" label="Resumen de permisos" />

    <div class="user-admin-card">
        <form class="permissions-search" method="GET" action="{{ route('control-acceso.permisos.index') }}" role="search">
            @if ($modulo !== '')
                <input type="hidden" name="modulo" value="{{ $modulo }}">
            @endif
            <div class="user-admin-search">
                <x-panel-icon name="search" />
                <input type="search" name="buscar" value="{{ $buscar }}" maxlength="120"
                    placeholder="Buscar por nombre o identificador…" aria-label="Buscar por nombre o identificador">
            </div>
            <select name="grupo" class="companies-control" aria-label="Grupo funcional">
                <option value="">Todos los grupos</option>
                @foreach ($gruposDisponibles as $clave => $nombre)
                    <option value="{{ $clave }}" @selected($grupo === $clave)>{{ $nombre }}</option>
                @endforeach
            </select>
            <button class="companies-control" type="submit">Buscar</button>
            @if ($modulo !== '' || $grupo !== '' || $buscar !== '')
                <a class="permissions-clear" href="{{ route('control-acceso.permisos.index') }}">Limpiar filtros</a>
            @endif
        </form>

        <nav class="user-admin-filters" aria-label="Filtrar permisos por módulo">
            @foreach (['' => 'Todos los módulos'] + $modulosDisponibles->all() as $clave => $nombre)
                <a href="{{ route('control-acceso.permisos.index', array_filter(['modulo' => $clave, 'buscar' => $buscar], fn ($valor) => $valor !== '')) }}"
                    @if ($modulo === $clave) aria-current="page" @endif>{{ $nombre }}</a>
            @endforeach
        </nav>

        @forelse ($resultados as $claveModulo => $grupos)
            <section class="permissions-module" aria-labelledby="permisos-modulo-{{ $claveModulo }}">
                <h2 id="permisos-modulo-{{ $claveModulo }}">{{ $etiquetas[$claveModulo]['nombre'] ?? $claveModulo }}</h2>
                @foreach ($grupos as $claveGrupo => $permisos)
                    <details class="permissions-group" @if ($loop->first || $buscar !== '' || $grupo !== '') open @endif>
                        <summary>
                            <x-panel-icon name="briefcase" />
                            <strong>{{ $etiquetas[$claveModulo]['grupos'][$claveGrupo]['nombre'] ?? $claveGrupo }}</strong>
                            <span>{{ $permisos->count() === 1 ? '1 permiso' : $permisos->count().' permisos' }}</span>
                            <x-panel-icon name="chevron" />
                        </summary>
                        <div>
                            @foreach ($permisos as $permiso)
                                <details class="permissions-entry">
                                    <summary>
                                        <span>
                                            <strong>{{ $permiso->nombre_visible }}</strong>
                                            <code>{{ $permiso->name }}</code>
                                        </span>
                                        <span class="companies-control permissions-detail-toggle" aria-hidden="true">
                                            <span>Ver</span><span>Ocultar</span>
                                        </span>
                                    </summary>
                                    <div class="permissions-detail">
                                        <p>{{ $permiso->descripcion }}</p>
                                        <dl>
                                            <div><dt>ID</dt><dd>{{ $permiso->id }}</dd></div>
                                            <div><dt>Guard</dt><dd>{{ $permiso->guard_name }}</dd></div>
                                            <div>
                                                <dt>Roles asociados</dt>
                                                <dd>{{ $permiso->roles->isEmpty() ? 'Sin roles asociados' : $permiso->roles->pluck('name')->sort()->join(', ') }}</dd>
                                            </div>
                                        </dl>
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    </details>
                @endforeach
            </section>
        @empty
            <p class="user-admin-empty">{{ $modulosDisponibles->isEmpty() ? 'Todavía no hay permisos registrados en el catálogo.' : 'No se encontraron permisos con esos filtros.' }}</p>
        @endforelse
    </div>
</section>
