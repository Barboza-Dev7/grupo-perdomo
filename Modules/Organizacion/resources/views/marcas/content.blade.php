@php
    $stats = [
        ['tag', 'Marcas registradas', $marcasTotal],
        ['tag', 'Marcas activas', $marcasActivas],
    ];
@endphp

<section class="organization-overview brands-overview" aria-labelledby="brands-title">
    <header class="organization-heading">
        <h1 id="brands-title">Marcas</h1>
        <p>Administra las marcas comercializadas por Grupo Perdomo.</p>
    </header>

    @include('organizacion::stats', ['statsLabel' => 'Resumen de marcas'])

    @if (session('marca_status'))
        <p class="companies-feedback" role="status">{{ session('marca_status') }}</p>
    @endif

    <section class="companies-card" aria-label="Listado de marcas">
        <form class="companies-toolbar" method="GET" action="{{ route('organizacion.marcas.index') }}" role="search" aria-label="Buscar marcas">
            @can('create', \Modules\Organizacion\Models\Marca::class)
                <a class="companies-primary" href="{{ route('organizacion.marcas.create') }}">
                    <x-panel-icon name="plus" />
                    Nueva marca
                </a>
            @endcan

            <div class="companies-search">
                <x-panel-icon name="search" />
                <input type="search" name="buscar" value="{{ $buscar }}" maxlength="100"
                    placeholder="Buscar marca..." aria-label="Buscar marca por nombre">
            </div>

            <div class="companies-filters">
                <select class="companies-control" name="estado" aria-label="Estado">
                    <option value="">Estado</option>
                    <option value="activa" @selected($estado === 'activa')>Activa</option>
                    <option value="inactiva" @selected($estado === 'inactiva')>Inactiva</option>
                </select>
                <button class="companies-control" type="submit">Buscar</button>
                @if ($buscar !== '' || $estado !== '')
                    <a class="companies-control" href="{{ route('organizacion.marcas.index') }}">Limpiar</a>
                @endif
            </div>
        </form>

        <div class="companies-table-scroll" tabindex="0" role="region" aria-label="Tabla de marcas">
            <table class="companies-table brands-table">
                <thead>
                    <tr>
                        <th scope="col">Marca</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($marcas as $marca)
                        <tr>
                            <th scope="row">
                                <div class="companies-identity">
                                    @include('organizacion::logo-image', ['record' => $marca, 'logoRoute' => 'organizacion.marcas.logo', 'fallback' => 'tag'])
                                    <strong>{{ $marca->nombre }}</strong>
                                </div>
                            </th>
                            <td class="brands-description">{{ $marca->descripcion ? str($marca->descripcion)->limit(150) : '—' }}</td>
                            <td>
                                <span @class(['companies-status', 'companies-status--inactive' => ! $marca->activo])>
                                    {{ $marca->activo ? 'Activa' : 'Inactiva' }}
                                </span>
                            </td>
                            <td>
                                @can('update', $marca)
                                    <div class="companies-row-actions">
                                        <a class="companies-control" href="{{ route('organizacion.marcas.edit', $marca) }}">
                                            <x-panel-icon name="pencil" /> Editar
                                        </a>
                                    </div>
                                @else
                                    —
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="companies-empty">
                                {{ $buscar !== '' || $estado !== '' ? 'No se encontraron marcas con esos filtros.' : 'Todavía no hay marcas registradas.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('organizacion::table-footer', ['records' => $marcas, 'recordLabel' => 'marcas'])
    </section>
</section>
