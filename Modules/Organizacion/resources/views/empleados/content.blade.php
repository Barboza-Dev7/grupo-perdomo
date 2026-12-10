@php
    $stats = [
        ['organization', 'Empleados registrados', $empleadosTotal],
        ['organization', 'Empleados activos', $empleadosActivos],
    ];
    $hayFiltros = $buscar !== '' || $estado !== '';
    $puedeEditar = auth()->user()->can('create', \Modules\Organizacion\Models\Empleado::class);
@endphp

<section class="organization-overview empleados-overview" aria-labelledby="empleados-title">
    <header class="organization-heading">
        <h1 id="empleados-title">Empleados</h1>
        <p>Administra los datos del personal de Grupo Perdomo.</p>
    </header>

    @include('organizacion::stats', ['statsLabel' => 'Resumen de empleados'])

    @if (session('empleado_status'))
        <p class="companies-feedback" role="status">{{ session('empleado_status') }}</p>
    @endif

    <section class="companies-card" aria-label="Listado de empleados">
        <form class="companies-toolbar" method="GET" action="{{ route('organizacion.empleados.index') }}"
            role="search" aria-label="Buscar empleados">
            @if ($puedeEditar)
                <a class="companies-primary" href="{{ route('organizacion.empleados.create') }}">
                    <x-panel-icon name="plus" /> Nuevo empleado
                </a>
            @endif

            <div class="companies-search">
                <x-panel-icon name="search" />
                <input type="search" name="buscar" value="{{ $buscar }}" maxlength="100"
                    placeholder="Buscar por nombre o documento..." aria-label="Nombre, apellido o documento">
            </div>

            <div class="companies-filters">
                <select class="companies-control" name="estado" aria-label="Estado">
                    <option value="">Todos los estados</option>
                    <option value="activo" @selected($estado === 'activo')>Activo</option>
                    <option value="inactivo" @selected($estado === 'inactivo')>Inactivo</option>
                </select>
                <button class="companies-control" type="submit">Buscar</button>
                @if ($hayFiltros)
                    <a class="companies-control" href="{{ route('organizacion.empleados.index') }}">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="companies-table-scroll" tabindex="0" role="region" aria-label="Tabla de empleados">
            <table class="companies-table empleados-table">
                <thead>
                    <tr>
                        @foreach (['Empleado', 'Documento', 'Contacto', 'Estado'] as $heading)
                            <th scope="col">{{ $heading }}</th>
                        @endforeach
                        @if ($puedeEditar)
                            <th scope="col">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($empleados as $empleado)
                        <tr>
                            <th scope="row">
                                <div class="companies-identity">
                                    <span class="organization-icon">
                                        @php($fotoUrl = $empleado->fotoUrl())
                                        @if ($fotoUrl !== null)
                                            <img class="employee-photo" src="{{ $fotoUrl }}" alt=""
                                                width="40" height="40" loading="lazy" decoding="async">
                                        @else
                                            <x-panel-icon name="user" />
                                        @endif
                                    </span>
                                    <a class="employee-profile-link" href="{{ route('organizacion.empleados.show', $empleado) }}">
                                        <strong>{{ $empleado->nombres }} {{ $empleado->apellidos }}</strong>
                                    </a>
                                </div>
                            </th>
                            <td>{{ $empleado->tipo_documento }} {{ $empleado->numero_documento }}</td>
                            <td>
                                @if ($empleado->correo !== null)
                                    <div>{{ $empleado->correo }}</div>
                                @endif
                                @if ($empleado->telefono !== null)
                                    <div>{{ $empleado->telefono }}</div>
                                @endif
                                @if ($empleado->correo === null && $empleado->telefono === null)
                                    —
                                @endif
                            </td>
                            <td>
                                <span @class(['companies-status', 'companies-status--inactive' => ! $empleado->activo])>
                                    {{ $empleado->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            @if ($puedeEditar)
                                <td>
                                    @can('update', $empleado)
                                        <div class="companies-row-actions">
                                            <a class="companies-control" href="{{ route('organizacion.empleados.edit', $empleado) }}"
                                                aria-label="Editar a {{ $empleado->nombres }} {{ $empleado->apellidos }}">
                                                <x-panel-icon name="pencil" /> Editar
                                            </a>
                                        </div>
                                    @endcan
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $puedeEditar ? 5 : 4 }}" class="companies-empty">
                                {{ $hayFiltros ? 'No se encontraron empleados con esos filtros.' : 'Todavía no hay empleados registrados.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('organizacion::table-footer', ['records' => $empleados, 'recordLabel' => 'empleados'])
    </section>
</section>
