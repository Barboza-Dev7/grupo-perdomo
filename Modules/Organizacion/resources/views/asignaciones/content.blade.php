@php
    $stats = [
        ['organization', 'Empleados', $empleadosTotal],
        ['briefcase', 'Con asignación vigente', $asignadosTotal],
        ['user', 'Sin asignación vigente', $empleadosTotal - $asignadosTotal],
    ];
    $puedeAsignar = auth()->user()->can('create', \Modules\Organizacion\Models\Asignacion::class);
@endphp

<section class="organization-overview assignments-overview" aria-labelledby="asignaciones-title">
    <header class="organization-heading">
        <h1 id="asignaciones-title">Asignaciones laborales</h1>
        <p>Consulta y gestiona la distribución del personal en la organización.</p>
    </header>

    @include('organizacion::stats', ['statsLabel' => 'Resumen de asignaciones'])

    <section class="companies-card" aria-label="Asignaciones por empleado">
        <form class="companies-toolbar" method="GET" action="{{ route('organizacion.asignaciones.index') }}" role="search">
            @if ($estado !== '')
                <input type="hidden" name="estado" value="{{ $estado }}">
            @endif
            <div class="companies-search">
                <x-panel-icon name="search" />
                <input type="search" name="buscar" maxlength="100" value="{{ $buscar }}" placeholder="Buscar empleado..."
                    aria-label="Buscar por nombre o apellido">
            </div>
            <button class="companies-control" type="submit">Buscar</button>
        </form>

        <nav class="assignment-filters site-detail-sections" aria-label="Filtrar por asignación vigente">
            @foreach (['' => 'Todos', 'asignados' => 'Asignados', 'sin-asignacion' => 'Sin asignación'] as $valor => $nombre)
                <a href="{{ route('organizacion.asignaciones.index', array_filter(['buscar' => $buscar, 'estado' => $valor], fn ($filtro) => $filtro !== '')) }}"
                    @if ($estado === $valor) aria-current="page" @endif>{{ $nombre }}</a>
            @endforeach
        </nav>

        <div class="companies-table-scroll" tabindex="0" role="region" aria-label="Tabla de asignaciones">
            <table class="companies-table assignments-table">
                <thead>
                    <tr>
                        <th scope="col">Empleado</th>
                        <th scope="col">Asignaciones vigentes</th>
                        <th scope="col">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($empleados as $empleado)
                        <tr>
                            <th scope="row">
                                <div class="companies-identity">
                                    <span class="organization-icon">
                                        @if ($empleado->fotoUrl())
                                            <img class="employee-photo" src="{{ $empleado->fotoUrl() }}" alt="" width="40" height="40" loading="lazy">
                                        @else
                                            <x-panel-icon name="user" />
                                        @endif
                                    </span>
                                    <strong>{{ $empleado->nombres }} {{ $empleado->apellidos }}</strong>
                                </div>
                            </th>
                            <td>
                                @forelse ($empleado->asignaciones as $asignacion)
                                    <div class="assignment-row-role">
                                        <strong>{{ $asignacion->cargo->nombre }}</strong>
                                        <span>{{ $asignacion->sede?->nombre ?? 'Corporativo' }} · {{ $asignacion->empresa->razon_social }}</span>
                                    </div>
                                @empty
                                    <span class="assignment-muted">Sin asignación vigente</span>
                                @endforelse
                            </td>
                            <td>
                                <a class="companies-control" href="{{ route('organizacion.empleados.asignaciones.index', $empleado) }}">
                                    @if ($puedeAsignar && $empleado->activo)
                                        {{ $empleado->asignaciones->isEmpty() ? 'Asignar' : 'Gestionar' }}
                                    @else
                                        Ver asignaciones
                                    @endif
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="companies-empty" colspan="3">No se encontraron empleados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('organizacion::table-footer', ['records' => $empleados, 'recordLabel' => 'empleados'])
    </section>
</section>
