@php
    $stats = [
        ['hierarchy', 'Puestos activos', $activos],
        ['organization', 'Puestos ocupados', $ocupados],
        ['briefcase', 'Puestos vacantes', $activos - $ocupados],
        ['info', 'Puestos inactivos', $inactivos],
    ];
@endphp

<section class="organization-overview" aria-labelledby="puestos-title">
    <header class="organization-heading">
        <h1 id="puestos-title">Puestos organizacionales</h1>
        <p>Administra las plazas laborales y la estructura jerárquica de Grupo Perdomo.</p>
    </header>

    @include('organizacion::stats', ['statsLabel' => 'Resumen de puestos'])

    @if (session('puesto_status'))
        <p class="companies-feedback" role="status">{{ session('puesto_status') }}</p>
    @endif

    <section class="companies-card" aria-label="Puestos registrados">
        <form class="companies-toolbar" method="GET" action="{{ route('organizacion.puestos.index') }}" role="search">
            @can('create', \Modules\Organizacion\Models\Puesto::class)
                <a class="companies-primary" href="{{ route('organizacion.puestos.create') }}"><x-panel-icon name="plus" /> Nuevo puesto</a>
            @endcan
            <div class="companies-search">
                <x-panel-icon name="search" />
                <input type="search" name="buscar" maxlength="100" value="{{ $buscar }}" placeholder="Nombre del puesto o del ocupante" aria-label="Buscar puesto u ocupante">
            </div>
            <div class="companies-filters position-filter-row">
                @include('organizacion::puestos.filtros')
                <select class="companies-control" name="estado" aria-label="Estado de ocupación">
                    <option value="">Ocupación</option>
                    @foreach (['activo' => 'Activo', 'ocupado' => 'Ocupado', 'vacante' => 'Vacante', 'inactivo' => 'Inactivo'] as $valor => $nombre)
                        <option value="{{ $valor }}" @selected($estado === $valor)>{{ $nombre }}</option>
                    @endforeach
                </select>
                <button type="submit" class="companies-control">Filtrar</button>
                @if ($buscar !== '' || $estado !== '' || array_filter($filtros))
                    <a class="companies-control" href="{{ route('organizacion.puestos.index') }}">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="companies-table-scroll" tabindex="0" role="region" aria-label="Tabla de puestos">
            <table class="companies-table positions-table">
                <thead><tr>
                    @foreach (['Puesto', 'Cargo', 'Empresa y sede', 'Superior', 'Ocupante', 'Estado', 'Acciones'] as $titulo)
                        <th scope="col">{{ $titulo }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @forelse ($puestos as $puesto)
                        @php($ocupante = $puesto->asignaciones->first()?->empleado)
                        <tr>
                            <th scope="row"><a class="employee-profile-link" href="{{ route('organizacion.puestos.show', $puesto) }}"><strong>{{ $puesto->nombre }}</strong></a></th>
                            <td>{{ $puesto->cargo->nombre }}</td>
                            <td>{{ $puesto->etiquetaCobertura() }}<br>{{ $puesto->sede?->nombre ?? 'Corporativo' }}</td>
                            <td>{{ $puesto->puestoSuperior?->nombre ?? '—' }}</td>
                            <td>{{ $ocupante ? $ocupante->nombres.' '.$ocupante->apellidos : '—' }}</td>
                            <td><span @class(['companies-status', 'companies-status--inactive' => ! $puesto->activo || ! $ocupante])>{{ ! $puesto->activo ? 'Inactivo' : ($ocupante ? 'Ocupado' : 'Vacante') }}</span></td>
                            <td><div class="companies-row-actions">
                                <a class="companies-control" href="{{ route('organizacion.puestos.show', $puesto) }}">Ver</a>
                                @can('update', $puesto)
                                    <a class="companies-control" href="{{ route('organizacion.puestos.edit', $puesto) }}">Editar</a>
                                @endcan
                            </div></td>
                        </tr>
                    @empty
                        <tr><td class="companies-empty" colspan="7">No se encontraron puestos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('organizacion::table-footer', ['records' => $puestos, 'recordLabel' => 'puestos'])
    </section>
</section>
