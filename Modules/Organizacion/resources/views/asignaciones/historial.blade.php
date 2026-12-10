<section class="site-detail-general" aria-labelledby="employee-assignments-title" data-panel-htmx>
    <div class="site-photo-heading">
        <h2 id="employee-assignments-title">Asignaciones laborales</h2>
        @can('create', \Modules\Organizacion\Models\Asignacion::class)
            @if ($empleado->activo)
                @php($crear = route('organizacion.empleados.asignaciones.create', $empleado))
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
            <article class="assignment-history-item">
                <div>
                    <h3>{{ $asignacion->cargo->nombre }}</h3>
                    <p>{{ $asignacion->empresa->razon_social }} · {{ $asignacion->sede?->nombre ?? 'Corporativo' }}</p>
                    <p>{{ $asignacion->cargo->area->nombre }}@if ($asignacion->cargo->departamento) · {{ $asignacion->cargo->departamento->nombre }}@endif</p>
                    @if ($asignacion->supervisor)
                        <p>Supervisor · {{ $asignacion->supervisor->empleado->nombres }} {{ $asignacion->supervisor->empleado->apellidos }}</p>
                    @endif
                    <p>{{ $asignacion->fecha_inicio->format('d/m/Y') }} a {{ $asignacion->fecha_fin?->format('d/m/Y') ?? 'sin fecha de fin' }}</p>
                </div>
                <div class="assignment-history-actions">
                    @php($vigente = $empleado->activo && $asignacion->vigenteEn($hoy))
                    <span @class(['companies-status', 'companies-status--inactive' => ! $vigente])>
                        {{ $vigente ? 'Vigente' : ($empleado->activo && $asignacion->activo && $asignacion->fecha_inicio->toDateString() > $hoy ? 'Programada' : 'Histórica') }}
                    </span>
                    @can('update', $asignacion)
                        @php($editar = route('organizacion.empleados.asignaciones.edit', [$empleado, $asignacion]))
                        <a class="companies-control" href="{{ $editar }}" hx-get="{{ $editar }}" hx-target="#asignacion-panel" hx-select="dialog.assignment-drawer">
                            <x-panel-icon name="pencil" /> Editar
                        </a>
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
