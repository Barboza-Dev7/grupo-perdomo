<section class="site-detail-general" aria-labelledby="employee-assignments-title" data-panel-htmx>
    <div class="site-photo-heading">
        <h2 id="employee-assignments-title">Asignaciones laborales</h2>
        @can('create', \Modules\Organizacion\Models\Asignacion::class)
            @if ($empleado->activo)
                @php
                    $crear = route('organizacion.empleados.asignaciones.create', $empleado);
                @endphp
                <a class="companies-primary" href="{{ $crear }}" hx-get="{{ $crear }}" hx-target="#asignacion-panel" hx-select="dialog.assignment-drawer">
                    <x-panel-icon name="plus" /> Nueva asignación
                </a>
            @endif
        @endcan
    </div>

    @if (session('asignacion_status'))
        <p class="companies-feedback" role="status">{{ session('asignacion_status') }}</p>
    @endif

    <div class="assignment-history">
        @forelse ($asignaciones as $asignacion)
            @php
                $puesto = $asignacion->puesto;
                $estructura = $asignacion->estructuraCargoHistorica();
                $vigente = $empleado->activo && $asignacion->vigenteEn($hoy);
                $supervision = $vigente ? $resolver->resolver($puesto, $empleado->id) : null;
            @endphp
            <article class="assignment-history-item">
                <div>
                    <h3><a class="employee-profile-link" href="{{ route('organizacion.puestos.show', $puesto) }}">{{ $puesto->nombre }}</a></h3>
                    <p>{{ $estructura['cargo'] }} · {{ $puesto->etiquetaCobertura() }} · {{ $puesto->sede?->nombre ?? 'Corporativo' }}</p>
                    <p>{{ $estructura['area'] }}@if ($estructura['departamento']) · {{ $estructura['departamento'] }}@endif</p>
                    @if ($estructura['origen'] !== 'al_asignar')
                        <p class="companies-field-help">Estructura tomada del catálogo disponible al incorporar el historial.</p>
                    @endif
                    @if ($vigente)
                        <p>Puesto superior · {{ $supervision['superior']?->nombre ?? 'Sin superior' }}</p>
                        <p>Supervisor efectivo · {{ $supervision['empleado']?->nombreCompleto() ?? 'Sin supervisor disponible' }}{{ $supervision['provisional'] ? ' (provisional)' : '' }}</p>
                    @endif
                    <p>{{ $asignacion->fecha_inicio->format('d/m/Y') }} – {{ $asignacion->fecha_fin?->format('d/m/Y') ?? 'Sin fecha de fin' }}</p>
                    <p>{{ $asignacion->principal ? 'Principal' : 'Secundaria' }}{{ $asignacion->temporal ? ' · Temporal' : '' }}</p>
                </div>
                <div class="assignment-history-actions">
                    <span @class(['companies-status', 'companies-status--inactive' => ! $vigente])>{{ $asignacion->estadoEn($hoy) }}</span>
                    @can('update', $asignacion)
                        @if ($asignacion->editable())
                            @php($editar = route('organizacion.empleados.asignaciones.edit', [$empleado, $asignacion]))
                            <a class="companies-control" href="{{ $editar }}" hx-get="{{ $editar }}" hx-target="#asignacion-panel" hx-select="dialog.assignment-drawer">Gestionar vigencia</a>
                        @endif
                    @endcan
                    @can('create', \Modules\Organizacion\Models\Asignacion::class)
                        @if ($estructura['origen'] !== 'al_asignar')
                        <p class="companies-field-help">Estructura tomada del catálogo disponible al incorporar el historial.</p>
                    @endif
                    @if ($vigente)
                            @php($trasladar = route('organizacion.empleados.asignaciones.create', ['empleado' => $empleado, 'traslado' => $asignacion->id]))
                            <a class="companies-control" href="{{ $trasladar }}" hx-get="{{ $trasladar }}" hx-target="#asignacion-panel" hx-select="dialog.assignment-drawer">Trasladar o ascender</a>
                        @endif
                    @endcan
                </div>
            </article>
        @empty
            <p class="assignment-muted">Este empleado todavía no tiene asignaciones laborales.</p>
        @endforelse
    </div>

    @if ($asignaciones->hasPages())
        @include('organizacion::table-footer', ['records' => $asignaciones, 'recordLabel' => 'asignaciones'])
    @endif
</section>

<div id="asignacion-panel">
    @isset($edicion)
        @include('organizacion::asignaciones.drawer')
    @endisset
</div>
