<x-app-layout>
    <x-slot:title>{{ $puesto->nombre }}</x-slot:title>

    <article class="site-detail" aria-labelledby="puesto-detail-title">
        <header class="site-detail-header">
            <a class="site-detail-back" href="{{ route('organizacion.puestos.index') }}"><x-panel-icon name="chevron" /> Volver a Puestos</a>
            <div class="site-detail-identity">
                <span class="organization-icon"><x-panel-icon name="hierarchy" /></span>
                <div>
                    <h1 id="puesto-detail-title">{{ $puesto->nombre }}</h1>
                    <p>{{ $puesto->cargo->nombre }} · {{ $puesto->etiquetaCobertura() }} · {{ $puesto->sede?->nombre ?? 'Corporativo' }}</p>
                    <span @class(['companies-status', 'companies-status--inactive' => ! $puesto->activo || ! $ocupacion])>
                        {{ ! $puesto->activo ? 'Inactivo' : ($ocupacion ? 'Ocupado' : 'Vacante') }}
                    </span>
                </div>
                @can('update', $puesto)
                    <a class="companies-control" href="{{ route('organizacion.puestos.edit', $puesto) }}"><x-panel-icon name="pencil" /> Editar puesto</a>
                @endcan
            </div>
            <nav class="site-detail-sections" aria-label="Secciones del puesto">
                @foreach (['general' => 'General', 'ocupacion' => 'Ocupación', 'jerarquia' => 'Jerarquía', 'historial' => 'Historial'] as $id => $etiqueta)
                    <a href="{{ route('organizacion.puestos.show', [$puesto, 'seccion' => $id]) }}" @if ($seccion === $id) aria-current="page" @endif>{{ $etiqueta }}</a>
                @endforeach
            </nav>
        </header>

        <section class="site-detail-general">
            @if (session('puesto_status'))
                <p class="companies-feedback" role="status">{{ session('puesto_status') }}</p>
            @endif

            @if ($seccion === 'general')
                <h2>Información del puesto</h2>
                <dl class="site-detail-fields">
                    <div><dt>Cargo</dt><dd>{{ $puesto->cargo->nombre }}</dd></div>
                    <div><dt>Empresa base</dt><dd>{{ $puesto->empresa?->razon_social ?? 'Sin empresa base' }}</dd></div>
                    <div><dt>Sede base</dt><dd>{{ $puesto->sede?->nombre ?? 'Sin sede base' }}</dd></div>
                    <div><dt>Cobertura</dt>
                        <dd>
                            @if ($puesto->cobertura === 'grupo')
                                Todas las empresas actuales y futuras
                            @elseif ($puesto->empresasCobertura->isNotEmpty())
                                <ul>
                                    @php($sedesPorEmpresa = $puesto->sedesCobertura->groupBy('pivot.empresa_id'))
                                    @foreach ($puesto->empresasCobertura as $empresaCubierta)
                                        <li>{{ $empresaCubierta->razon_social }} · {{ $sedesPorEmpresa->get($empresaCubierta->id)?->pluck('nombre')->implode(', ') ?? 'Todas sus sedes' }}</li>
                                    @endforeach
                                </ul>
                            @else
                                {{ $puesto->empresa?->razon_social }} · {{ $puesto->sede?->nombre ?? 'Todas sus sedes' }}
                            @endif
                        </dd>
                    </div>
                    <div><dt>Área</dt><dd>{{ $puesto->cargo->area->nombre }}</dd></div>
                    <div><dt>Departamento</dt><dd>{{ $puesto->cargo->departamento?->nombre ?? 'Sin departamento' }}</dd></div>
                    <div><dt>Descripción</dt><dd>{{ $puesto->descripcion ?? 'Sin descripción' }}</dd></div>
                </dl>
            @elseif ($seccion === 'ocupacion')
                <h2>Ocupación del puesto</h2>
                <p class="position-detail-note">Ocupante actual · {{ $ocupacion ? $ocupacion->empleado->nombres.' '.$ocupacion->empleado->apellidos : 'Vacante' }}</p>
                @if ($empleados->isNotEmpty())
                    <form class="companies-toolbar" method="GET" action="{{ route('organizacion.puestos.asignar', $puesto) }}">
                        <select class="companies-control" name="empleado_id" aria-label="Empleado" required>
                            <option value="">Selecciona un empleado</option>
                            @foreach ($empleados as $empleado)
                                <option value="{{ $empleado->id }}">{{ $empleado->nombres }} {{ $empleado->apellidos }}</option>
                            @endforeach
                        </select>
                        <button class="companies-primary" type="submit">Asignar empleado</button>
                    </form>
                @endif
                <div class="assignment-history">
                    @forelse ($ocupaciones as $asignacion)
                        @php($estructura = $asignacion->estructuraCargoHistorica())
                        <div class="assignment-history-item">
                            <div>
                                <a class="employee-profile-link" href="{{ route('organizacion.empleados.show', $asignacion->empleado) }}"><strong>{{ $asignacion->empleado->nombres }} {{ $asignacion->empleado->apellidos }}</strong></a>
                                <p>{{ $asignacion->fecha_inicio->format('d/m/Y') }} – {{ $asignacion->fecha_fin?->format('d/m/Y') ?? 'Sin fecha de fin' }} · {{ $asignacion->principal ? 'Principal' : 'Secundaria' }}{{ $asignacion->temporal ? ' · Temporal' : '' }}</p>
                                <p>{{ $estructura['cargo'] }} · {{ $estructura['area'] }}@if ($estructura['departamento']) · {{ $estructura['departamento'] }}@endif</p>
                                @if ($estructura['origen'] !== 'al_asignar')
                                    <p class="companies-field-help">Estructura tomada del catálogo disponible al incorporar el historial.</p>
                                @endif
                                <p>{{ $asignacion->estadoEn(\Modules\Organizacion\Support\FechaOperativa::hoy()->toDateString()) }}</p>
                            </div>
                            @can('update', $asignacion)
                                @if ($asignacion->editable())
                                    <a class="companies-control" href="{{ route('organizacion.empleados.asignaciones.edit', [$asignacion->empleado, $asignacion]) }}">Gestionar ocupación</a>
                                @endif
                            @endcan
                        </div>
                    @empty
                        <p class="position-detail-note">Este puesto todavía no tiene ocupaciones registradas.</p>
                    @endforelse
                </div>
                @include('organizacion::table-footer', ['records' => $ocupaciones, 'recordLabel' => 'ocupaciones'])
            @elseif ($seccion === 'jerarquia')
                <h2>Jerarquía del puesto</h2>
                <dl class="site-detail-fields">
                    <div><dt>Puesto superior</dt><dd>{{ $supervision['superior']?->nombre ?? 'Sin superior' }}</dd></div>
                    <div><dt>Ocupante del puesto superior</dt><dd>{{ $supervision['superior']?->asignaciones->first()?->empleado?->nombreCompleto() ?? '—' }}</dd></div>
                    <div><dt>Supervisor efectivo</dt><dd>{{ $supervision['empleado']?->nombreCompleto() ?? 'Sin supervisor disponible' }}{{ $supervision['provisional'] ? ' · Provisional' : '' }}</dd></div>
                    <div><dt>Puesto del supervisor efectivo</dt><dd>{{ $supervision['puesto']?->nombre ?? '—' }}</dd></div>
                    <div><dt>Subordinados directos</dt><dd>{{ $subordinados['directos']->count() }}</dd></div>
                    <div><dt>Subordinados indirectos</dt><dd>{{ $subordinados['todos']->count() - $subordinados['directos']->count() }}</dd></div>
                    <div><dt>Puestos ocupados bajo su estructura</dt><dd>{{ $subordinados['todos']->filter(fn ($subordinado) => $subordinado->activo && $subordinado->asignaciones->isNotEmpty())->count() }}</dd></div>
                    <div><dt>Puestos vacantes bajo su estructura</dt><dd>{{ $subordinados['todos']->filter(fn ($subordinado) => $subordinado->activo && $subordinado->asignaciones->isEmpty())->count() }}</dd></div>
                </dl>
                <ul class="assignment-history">
                    @foreach ($subordinados['todos'] as $subordinado)
                        <li class="assignment-history-item"><a class="employee-profile-link" href="{{ route('organizacion.puestos.show', $subordinado) }}">{{ $subordinado->nombre }}</a>
                            <span>{{ $subordinados['directos']->contains('id', $subordinado->id) ? 'Directo' : 'Indirecto' }}</span></li>
                    @endforeach
                </ul>
            @else
                <h2>Historial del puesto</h2>
                <ul class="assignment-history">
                    @forelse ($eventos as $evento)
                        <li class="assignment-history-item">
                            <div><strong>{{ ucfirst(str_replace('_', ' ', $evento->tipo)) }}</strong>
                                <p>{{ $evento->created_at->format('d/m/Y H:i') }} · {{ $evento->usuario?->name ?? 'Sistema' }}</p>
                                @if ($evento->tipo === 'actualizado')
                                    @if (($evento->datos['antes']['puesto_superior_id'] ?? null) !== ($evento->datos['despues']['puesto_superior_id'] ?? null))
                                        <p>Superior anterior · {{ $evento->datos['antes']['superior_nombre'] ?? 'Sin superior' }}</p>
                                        <p>Nuevo superior · {{ $evento->datos['despues']['superior_nombre'] ?? 'Sin superior' }}</p>
                                    @endif
                                    @if (array_key_exists('empresas_y_sedes', $evento->datos['antes'])
                                        && $evento->datos['antes']['empresas_y_sedes'] != $evento->datos['despues']['empresas_y_sedes'])
                                        <p>Cobertura organizacional actualizada.</p>
                                    @endif
                                    @if ($evento->datos['antes']['activo'] !== $evento->datos['despues']['activo'])
                                        <p>Estado · {{ $evento->datos['despues']['activo'] ? 'Activado' : 'Desactivado' }}</p>
                                    @endif
                                @endif
                                @if (isset($evento->datos['asignacion_id']))
                                    <p>Asignación #{{ $evento->datos['asignacion_id'] }}</p>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="position-detail-note">Todavía no hay cambios registrados.</li>
                    @endforelse
                </ul>
                @include('organizacion::table-footer', ['records' => $eventos, 'recordLabel' => 'eventos'])
            @endif
        </section>
    </article>
</x-app-layout>
