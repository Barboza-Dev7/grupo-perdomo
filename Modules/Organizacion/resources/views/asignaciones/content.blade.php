@php
    $stats = [
        ['organization', 'Empleados', $empleadosTotal],
        ['briefcase', 'Con asignación vigente', $asignadosTotal],
        ['user', 'Sin asignación vigente', $empleadosTotal - $asignadosTotal],
        ['hierarchy', 'Con varias asignaciones', $multiplesTotal],
    ];
    $puedeAsignar = auth()->user()->can('create', \Modules\Organizacion\Models\Asignacion::class);
@endphp

<section class="organization-overview" aria-labelledby="asignaciones-title">
    <header class="organization-heading">
        <h1 id="asignaciones-title">Asignaciones laborales</h1>
        <p>Consulta los puestos que ocupa cada empleado y su historial laboral.</p>
    </header>
    @include('organizacion::stats', ['statsLabel' => 'Resumen de asignaciones'])

    <section class="companies-card" aria-label="Asignaciones por empleado">
        <form class="companies-toolbar" method="GET" action="{{ route('organizacion.asignaciones.index') }}" role="search">
            <div class="companies-search">
                <x-panel-icon name="search" />
                <input type="search" name="buscar" maxlength="100" value="{{ $buscar }}" placeholder="Buscar empleado..." aria-label="Buscar por nombre o apellido">
            </div>
            <div class="companies-filters position-filter-row">
                @include('organizacion::puestos.filtros')
                <select class="companies-control" name="estado" aria-label="Estado de asignación">
                    <option value="">Todos los estados</option>
                    @foreach (['asignados' => 'Asignados', 'sin-asignacion' => 'Sin asignación', 'multiples' => 'Varias asignaciones'] as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected($estado === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                <button class="companies-control" type="submit">Filtrar</button>
                @if ($buscar !== '' || $estado !== '' || array_filter($filtros))
                    <a class="companies-control" href="{{ route('organizacion.asignaciones.index') }}">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="companies-table-scroll" tabindex="0" role="region" aria-label="Tabla de asignaciones">
            <table class="companies-table assignments-table">
                <thead><tr>
                    @foreach (['Empleado', 'Puesto y cargo', 'Empresa y sede', 'Vigentes', 'Estado', 'Acción'] as $titulo)
                        <th scope="col">{{ $titulo }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @forelse ($empleados as $empleado)
                        <tr>
                            <th scope="row"><a class="employee-profile-link" href="{{ route('organizacion.empleados.show', $empleado) }}"><strong>{{ $empleado->nombreCompleto() }}</strong></a></th>
                            <td>
                                @forelse ($empleado->asignaciones as $asignacion)
                                    <div class="assignment-row-role">
                                        <a href="{{ route('organizacion.puestos.show', $asignacion->puesto) }}"><strong>{{ $asignacion->puesto->nombre }}</strong></a>
                                        <span>{{ $asignacion->puesto->cargo->nombre }}{{ $asignacion->principal ? ' · Principal' : '' }}</span>
                                    </div>
                                @empty
                                    <span class="assignment-muted">Sin puesto vigente</span>
                                @endforelse
                            </td>
                            <td>
                                @foreach ($empleado->asignaciones as $asignacion)
                                    <div class="assignment-row-role">
                                        <strong>{{ $asignacion->puesto->etiquetaCobertura() }}</strong>
                                        <span>{{ $asignacion->puesto->sede?->nombre ?? 'Corporativo' }}</span>
                                    </div>
                                @endforeach
                            </td>
                            <td>{{ $empleado->asignaciones_vigentes_count }}</td>
                            <td>{{ $empleado->activo ? 'Activo' : 'Inactivo' }}</td>
                            <td><a class="companies-control" href="{{ route('organizacion.empleados.asignaciones.index', $empleado) }}">
                                {{ $puedeAsignar && $empleado->activo ? ($empleado->asignaciones_vigentes_count ? 'Gestionar' : 'Asignar') : 'Ver asignaciones' }}
                            </a></td>
                        </tr>
                    @empty
                        <tr><td class="companies-empty" colspan="6">No se encontraron empleados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('organizacion::table-footer', ['records' => $empleados, 'recordLabel' => 'empleados'])
    </section>
</section>
