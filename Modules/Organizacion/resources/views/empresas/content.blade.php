@php
    $stats = [
        ['building', 'Empresas activas', $empresasActivas],
        ['pin', 'Sedes asociadas', $sedesTotal],
        ['tag', 'Marcas relacionadas', $marcasRelacionadas],
        ['organization', 'Empleados asignados', $empleadosAsignados],
    ];
@endphp

<section class="organization-overview companies-overview" aria-labelledby="companies-title">
    <header class="organization-heading">
        <h1 id="companies-title">Empresas</h1>
        <p>Administra las personas jurídicas del Grupo Perdomo.</p>
    </header>

    @include('organizacion::stats', ['statsLabel' => 'Resumen de empresas'])

    @if (session('empresa_status'))
        <p class="companies-feedback" role="status">{{ session('empresa_status') }}</p>
    @endif

    <div class="companies-layout">
        <section class="companies-card" aria-label="Listado de empresas">
            <form class="companies-toolbar" method="GET" action="{{ route('organizacion.empresas.index') }}" role="search" aria-label="Buscar empresas">
                @can('create', \Modules\Organizacion\Models\Empresa::class)
                    <a class="companies-primary" href="{{ route('organizacion.empresas.create') }}">
                        <x-panel-icon name="plus" />
                        Nueva empresa
                    </a>
                @endcan

                <div class="companies-search">
                    <x-panel-icon name="search" />
                    <input type="search" name="buscar" value="{{ $buscar }}" maxlength="150"
                        placeholder="Buscar empresa..." aria-label="Buscar empresa por nombre o NIT">
                </div>

                <div class="companies-filters">
                    <select class="companies-control" name="estado" aria-label="Estado">
                        <option value="">Estado</option>
                        <option value="activa" @selected($estado === 'activa')>Activa</option>
                        <option value="inactiva" @selected($estado === 'inactiva')>Inactiva</option>
                    </select>
                    <button class="companies-control" type="submit">Buscar</button>
                    @if ($buscar !== '' || $estado !== '')
                        <a class="companies-control" href="{{ route('organizacion.empresas.index') }}">Limpiar</a>
                    @endif
                </div>
            </form>

            <div class="companies-table-scroll" tabindex="0" role="region" aria-label="Tabla de empresas">
                <table class="companies-table">
                    <thead>
                        <tr>
                            @foreach (['Empresa', 'NIT', 'Sedes', 'Puestos que cubren la empresa', 'Estado', 'Acciones'] as $heading)
                                <th scope="col">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($empresas as $empresa)
                            <tr>
                                <th scope="row">
                                    <div class="companies-identity">
                                        @include('organizacion::logo-image', ['record' => $empresa, 'logoRoute' => 'organizacion.empresas.logo', 'fallback' => 'building'])
                                        <div>
                                            <strong>{{ $empresa->razon_social }}</strong>
                                            @if ($empresa->nombre_comercial)
                                                <span>{{ $empresa->nombre_comercial }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </th>
                                <td>{{ $empresa->nit }}</td>
                                <td>{{ $empresa->sedes_activas_count }}</td>
                                <td>
                                    <a class="employee-profile-link" href="{{ route('organizacion.puestos.index', ['empresa' => $empresa->id, 'estado' => 'activo']) }}">
                                        {{ $empresa->puestos_ocupados_count }} de {{ $empresa->puestos_count }} ocupados
                                    </a>
                                    <br><a class="employee-profile-link" href="{{ route('organizacion.asignaciones.index', ['empresa' => $empresa->id]) }}">Ver personal</a>
                                </td>
                                <td>
                                    <span @class(['companies-status', 'companies-status--inactive' => ! $empresa->activa])>
                                        {{ $empresa->activa ? 'Activa' : 'Inactiva' }}
                                    </span>
                                </td>
                                <td>
                                    @can('update', $empresa)
                                        <div class="companies-row-actions">
                                            <a class="companies-control" href="{{ route('organizacion.empresas.edit', $empresa) }}">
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
                                <td colspan="6" class="companies-empty">
                                    {{ $buscar !== '' || $estado !== '' ? 'No se encontraron empresas con esos filtros.' : 'Todavía no hay empresas registradas.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @include('organizacion::table-footer', ['records' => $empresas, 'recordLabel' => 'empresas'])
        </section>

        <aside class="companies-card companies-quick" aria-labelledby="companies-quick-title">
            <h2 id="companies-quick-title">Acciones rápidas</h2>
            <ul class="companies-quick-list">
                @can('create', \Modules\Organizacion\Models\Empresa::class)
                    <li>
                        <a href="{{ route('organizacion.empresas.create') }}">
                            <span class="organization-icon"><x-panel-icon name="building-add" /></span>
                            <div>
                                <h3>Crear empresa</h3>
                                <p>Registra una nueva persona jurídica</p>
                            </div>
                            <span class="organization-chevron"><x-panel-icon name="chevron" /></span>
                        </a>
                    </li>
                @endcan
                <li>
                    <span class="organization-icon"><x-panel-icon name="hierarchy" /></span>
                    <div>
                        <h3>Ver estructura</h3>
                        <p>Consulta la estructura del grupo</p>
                    </div>
                    <span class="organization-chevron"><x-panel-icon name="chevron" /></span>
                </li>
                <li>
                    <span class="organization-icon"><x-panel-icon name="download" /></span>
                    <div>
                        <h3>Exportar listado</h3>
                        <p>Descarga el listado de empresas</p>
                    </div>
                    <span class="organization-chevron"><x-panel-icon name="chevron" /></span>
                </li>
            </ul>

            <div class="companies-summary">
                <x-panel-icon name="info" />
                <div>
                    <h3>Total de registros: {{ $empresas->total() }}</h3>
                    <p>Gestiona las empresas del Grupo Perdomo, sus sedes, marcas y empleados asociados.</p>
                </div>
            </div>
        </aside>
    </div>
</section>
