@php
    $stats = [
        ['pin', 'Sedes registradas', $sedesTotal],
        ['building', 'Sedes activas', $sedesActivas],
    ];
@endphp

<section class="organization-overview sites-overview" aria-labelledby="sites-title">
    <header class="organization-heading">
        <h1 id="sites-title">Sedes</h1>
        <p>Administra los establecimientos y ubicaciones de las empresas del grupo.</p>
    </header>

    @include('organizacion::stats', ['statsLabel' => 'Resumen de sedes'])

    @if (session('sede_status'))
        <p class="companies-feedback" role="status">{{ session('sede_status') }}</p>
    @endif

    <section class="companies-card" aria-label="Listado de sedes">
        <form class="companies-toolbar" method="GET" action="{{ route('organizacion.sedes.index') }}" role="search" aria-label="Buscar sedes">
            @can('create', \Modules\Organizacion\Models\Sede::class)
                <a class="companies-primary" href="{{ route('organizacion.sedes.create') }}">
                    <x-panel-icon name="plus" />
                    Nueva sede
                </a>
            @endcan

            <div class="companies-search">
                <x-panel-icon name="search" />
                <input type="search" name="buscar" value="{{ $buscar }}" maxlength="150"
                    placeholder="Buscar sede, empresa o ubicación..." aria-label="Buscar sede, empresa o ubicación">
            </div>

            <div class="companies-filters">
                <select class="companies-control" name="estado" aria-label="Estado">
                    <option value="">Estado</option>
                    <option value="activa" @selected($estado === 'activa')>Activa</option>
                    <option value="inactiva" @selected($estado === 'inactiva')>Inactiva</option>
                </select>
                <button class="companies-control" type="submit">Buscar</button>
                @if ($buscar !== '' || $estado !== '')
                    <a class="companies-control" href="{{ route('organizacion.sedes.index') }}">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="companies-table-scroll" tabindex="0" role="region" aria-label="Tabla de sedes">
            <table class="companies-table sites-table">
                <thead>
                    <tr>
                        @foreach (['Sede', 'Empresa', 'Departamento', 'Ciudad', 'Teléfono', 'Estado', 'Acciones'] as $heading)
                            <th scope="col">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sedes as $sede)
                        <tr>
                            <th scope="row">
                                <div class="companies-identity">
                                    <span class="organization-icon"><x-panel-icon name="pin" /></span>
                                    <div>
                                        <strong>{{ $sede->nombre }}</strong>
                                        <span>{{ $sede->direccion }}</span>
                                    </div>
                                </div>
                            </th>
                            <td>{{ $sede->empresa->razon_social }}</td>
                            <td>{{ $sede->departamento }}</td>
                            <td>{{ $sede->ciudad }}</td>
                            <td>{{ $sede->telefono ?? '—' }}</td>
                            <td>
                                <span @class(['companies-status', 'companies-status--inactive' => ! $sede->activo])>
                                    {{ $sede->activo ? 'Activa' : 'Inactiva' }}
                                </span>
                            </td>
                            <td>
                                <div class="companies-row-actions">
                                    <a class="companies-control" href="{{ route('organizacion.sedes.show', $sede) }}"
                                        aria-label="Ver {{ $sede->nombre }}">
                                        <x-panel-icon name="eye" /> Ver
                                    </a>
                                    @can('update', $sede)
                                        <a class="companies-control" href="{{ route('organizacion.sedes.edit', $sede) }}">
                                            <x-panel-icon name="pencil" /> Editar
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="companies-empty">
                                {{ $buscar !== '' || $estado !== '' ? 'No se encontraron sedes con esos filtros.' : 'Todavía no hay sedes registradas.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('organizacion::table-footer', ['records' => $sedes, 'recordLabel' => 'sedes'])
    </section>
</section>
