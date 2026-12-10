@php
    $stats = [
        ['briefcase', 'Cargos registrados', $cargosTotal],
        ['organization', 'Cargos activos', $cargosActivos],
    ];
    $hayFiltros = $buscar !== '' || $areaFiltro !== null || $estado !== '';
    $puedeEditar = auth()->user()->can('create', \Modules\Organizacion\Models\Cargo::class);
@endphp

<section class="organization-overview cargos-overview" aria-labelledby="cargos-title">
    <header class="organization-heading">
        <h1 id="cargos-title">Cargos</h1>
        <p>Administra los puestos de trabajo del grupo empresarial.</p>
    </header>

    @include('organizacion::stats', ['statsLabel' => 'Resumen de cargos'])

    @if (session('cargo_status'))
        <p class="companies-feedback" role="status">{{ session('cargo_status') }}</p>
    @endif

    <section class="companies-card" aria-label="Listado de cargos">
        <form class="companies-toolbar" method="GET" action="{{ route('organizacion.cargos.index') }}"
            role="search" aria-label="Buscar cargos">
            @if ($puedeEditar)
                <a class="companies-primary" href="{{ route('organizacion.cargos.create') }}">
                    <x-panel-icon name="plus" /> Nuevo cargo
                </a>
            @endif

            <div class="companies-search">
                <x-panel-icon name="search" />
                <input type="search" name="buscar" value="{{ $buscar }}" maxlength="100"
                    placeholder="Buscar cargo..." aria-label="Nombre del cargo">
            </div>

            <div class="companies-filters">
                <select class="companies-control" name="area" aria-label="Área">
                    <option value="">Todas las áreas</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected($areaFiltro === $area->id)>{{ $area->nombre }}</option>
                    @endforeach
                </select>
                <select class="companies-control" name="estado" aria-label="Estado">
                    <option value="">Todos los estados</option>
                    <option value="activo" @selected($estado === 'activo')>Activo</option>
                    <option value="inactivo" @selected($estado === 'inactivo')>Inactivo</option>
                </select>
                <button class="companies-control" type="submit">Buscar</button>
                @if ($hayFiltros)
                    <a class="companies-control" href="{{ route('organizacion.cargos.index') }}">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="companies-table-scroll" tabindex="0" role="region" aria-label="Tabla de cargos">
            <table class="companies-table cargos-table">
                <thead>
                    <tr>
                        @foreach (['Cargo', 'Área', 'Departamento', 'Estado'] as $heading)
                            <th scope="col">{{ $heading }}</th>
                        @endforeach
                        @if ($puedeEditar)
                            <th scope="col">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cargos as $cargo)
                        <tr>
                            <th scope="row">
                                <div class="companies-identity">
                                    <span class="organization-icon"><x-panel-icon name="briefcase" /></span>
                                    <div>
                                        <strong>{{ $cargo->nombre }}</strong>
                                        @if ($cargo->descripcion)
                                            <span>{{ \Illuminate\Support\Str::limit($cargo->descripcion, 90) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </th>
                            <td>{{ $cargo->area->nombre }}</td>
                            <td>{{ $cargo->departamento?->nombre ?? 'Sin departamento' }}</td>
                            <td>
                                <span @class(['companies-status', 'companies-status--inactive' => ! $cargo->activo])>
                                    {{ $cargo->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            @if ($puedeEditar)
                                <td>
                                    @can('update', $cargo)
                                        <div class="companies-row-actions">
                                            <a class="companies-control" href="{{ route('organizacion.cargos.edit', $cargo) }}"
                                                aria-label="Editar {{ $cargo->nombre }}">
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
                                {{ $hayFiltros ? 'No se encontraron cargos con esos filtros.' : 'Todavía no hay cargos registrados.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('organizacion::table-footer', ['records' => $cargos, 'recordLabel' => 'cargos'])
    </section>
</section>
