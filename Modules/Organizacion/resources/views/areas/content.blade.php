@php
    $stats = [
        ['layers', 'Áreas registradas', $areasTotal],
        ['hierarchy', 'Departamentos', $departamentosTotal],
        ['chart', 'Áreas activas', $areasActivas],
    ];
@endphp

<section class="organization-overview structure-overview" aria-labelledby="structure-title">
    <div class="structure-overview-header">
        <header class="organization-heading">
            <h1 id="structure-title">Áreas y departamentos</h1>
            <p>Administra la estructura funcional del grupo empresarial.</p>
        </header>

        @can('create', \Modules\Organizacion\Models\Area::class)
            <a class="companies-primary" href="{{ route('organizacion.areas.create') }}">
                <x-panel-icon name="plus" /> Nueva área
            </a>
        @endcan
    </div>

    @include('organizacion::stats', ['statsLabel' => 'Resumen de áreas y departamentos'])

    @if (session('estructura_status'))
        <p class="companies-feedback" role="status">{{ session('estructura_status') }}</p>
    @endif

    <div class="structure-layout">
        <section class="companies-card structure-areas" aria-labelledby="area-list-title">
            <h2 id="area-list-title">Áreas</h2>

            <form class="structure-search" method="GET" action="{{ route('organizacion.areas.index') }}" role="search" aria-label="Buscar áreas">
                <div class="companies-search">
                    <x-panel-icon name="search" />
                    <input type="search" name="buscar" value="{{ $buscar }}" maxlength="100"
                        placeholder="Buscar área..." aria-label="Buscar área por nombre">
                </div>
                <button class="companies-control" type="submit">Buscar</button>
                @if ($buscar !== '')
                    <a class="companies-control" href="{{ route('organizacion.areas.index') }}">Limpiar</a>
                @endif
            </form>

            <ul class="structure-area-list">
                @forelse ($areas as $area)
                    <li>
                        <a href="{{ route('organizacion.areas.index', [
                            'area' => $area->id,
                            'buscar' => $buscar !== '' ? $buscar : null,
                            'pagina_areas' => $areas->currentPage() > 1 ? $areas->currentPage() : null,
                        ]) }}" @if ($seleccionada?->is($area)) aria-current="true" @endif>
                            <x-panel-icon name="layers" />
                            <span>
                                <strong>{{ $area->nombre }}</strong>
                                <small>{{ $area->departamentos_count }} {{ $area->departamentos_count === 1 ? 'departamento' : 'departamentos' }}</small>
                            </span>
                            <span class="organization-chevron"><x-panel-icon name="chevron" /></span>
                        </a>
                    </li>
                @empty
                    <li class="structure-empty">{{ $buscar !== '' ? 'No se encontraron áreas con ese nombre.' : 'Todavía no hay áreas registradas.' }}</li>
                @endforelse
            </ul>

            @if ($areas->hasPages())
                @include('organizacion::table-footer', ['records' => $areas, 'recordLabel' => 'áreas'])
            @endif
        </section>

        @if ($seleccionada)
            <section class="companies-card structure-detail" aria-labelledby="selected-area-title">
                <header class="structure-area-header">
                    <div class="structure-heading-row">
                        <span class="organization-icon"><x-panel-icon name="layers" /></span>
                        <div>
                            <h2 id="selected-area-title">{{ $seleccionada->nombre }}</h2>
                            <span @class(['companies-status', 'companies-status--inactive' => ! $seleccionada->activo])>
                                {{ $seleccionada->activo ? 'Activa' : 'Inactiva' }}
                            </span>
                        </div>
                        @can('update', $seleccionada)
                            <a class="companies-control structure-edit" href="{{ route('organizacion.areas.edit', $seleccionada) }}">
                                <x-panel-icon name="pencil" /> Editar área
                            </a>
                        @endcan
                    </div>

                    @if ($seleccionada->descripcion)
                        <p class="structure-description">{{ $seleccionada->descripcion }}</p>
                    @endif
                </header>

                <div class="structure-departments">
                    <div class="structure-departments-header">
                        <h3>Departamentos ({{ $departamentos->total() }})</h3>
                        @can('create', \Modules\Organizacion\Models\Departamento::class)
                            <a class="companies-control" href="{{ route('organizacion.areas.departamentos.create', $seleccionada) }}">
                                <x-panel-icon name="plus" /> Nuevo departamento
                            </a>
                        @endcan
                    </div>

                    <ul class="structure-department-list">
                        @forelse ($departamentos as $departamento)
                            <li>
                                <div class="structure-department-heading">
                                    <x-panel-icon name="hierarchy" />
                                    <h4>{{ $departamento->nombre }}</h4>
                                    @can('update', $departamento)
                                        <a class="companies-control structure-edit"
                                            href="{{ route('organizacion.areas.departamentos.edit', [$seleccionada, $departamento]) }}">
                                            <x-panel-icon name="pencil" /> Editar
                                        </a>
                                    @endcan
                                </div>

                                @if ($departamento->descripcion)
                                    <p class="structure-description">{{ $departamento->descripcion }}</p>
                                @endif

                                <span @class(['companies-status', 'companies-status--inactive' => ! $departamento->activo])>
                                    {{ $departamento->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </li>
                        @empty
                            <li class="structure-empty">Esta área todavía no tiene departamentos.</li>
                        @endforelse
                    </ul>

                    @if ($departamentos->hasPages())
                        @include('organizacion::table-footer', ['records' => $departamentos, 'recordLabel' => 'departamentos'])
                    @endif
                </div>
            </section>
        @else
            <section class="companies-card structure-empty-detail" aria-label="Detalle del área">
                <span class="organization-icon"><x-panel-icon name="hierarchy" /></span>
                <p>Selecciona un área para ver sus departamentos.</p>
            </section>
        @endif
    </div>
</section>
