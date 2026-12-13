@php($seccion = $seccion ?? (isset($asignaciones) ? 'asignaciones' : 'general'))

<x-app-layout>
    <x-slot:title>{{ $empleado->nombres }} {{ $empleado->apellidos }}</x-slot:title>

    <article class="site-detail" aria-labelledby="employee-profile-title">
        <header class="site-detail-header">
            <a class="site-detail-back" href="{{ isset($asignaciones) ? route('organizacion.asignaciones.index') : route('organizacion.empleados.index') }}">
                <x-panel-icon name="chevron" /> {{ isset($asignaciones) ? 'Volver a Asignaciones' : 'Volver a Empleados' }}
            </a>
            <div class="site-detail-identity">
                <span class="organization-icon">
                    @if ($empleado->fotoUrl())
                        <img class="employee-photo" src="{{ $empleado->fotoUrl() }}" alt="" width="52" height="52">
                    @else
                        <x-panel-icon name="user" />
                    @endif
                </span>
                <div>
                    <h1 id="employee-profile-title">{{ $empleado->nombres }} {{ $empleado->apellidos }}</h1>
                    <p>{{ $empleado->tipo_documento }} {{ $empleado->numero_documento }}</p>
                    <span @class(['companies-status', 'companies-status--inactive' => ! $empleado->activo])>{{ $empleado->activo ? 'Activo' : 'Inactivo' }}</span>
                </div>
            </div>
            <nav class="site-detail-sections" aria-label="Secciones del perfil">
                <a href="{{ route('organizacion.empleados.show', $empleado) }}" @if ($seccion === 'general') aria-current="page" @endif>General</a>
                @can('organization.asignaciones.view')
                <a href="{{ route('organizacion.empleados.asignaciones.index', $empleado) }}" @if ($seccion === 'asignaciones') aria-current="page" @endif>Asignaciones laborales</a>
                @endcan
                @can('update', $empleado)
                    <a href="{{ route('organizacion.empleados.acceso.show', $empleado) }}" @if ($seccion === 'acceso') aria-current="page" @endif>Acceso al sistema</a>
                @endcan
            </nav>
        </header>

        @if ($seccion === 'acceso')
            @include('organizacion::empleados.acceso')
        @elseif ($seccion === 'asignaciones')
            @include('organizacion::asignaciones.historial')
        @else
            <section class="site-detail-general" aria-labelledby="employee-general-title">
                <h2 id="employee-general-title">Información general</h2>
                <dl class="site-detail-fields">
                    <div><dt>Nombres</dt><dd>{{ $empleado->nombres }}</dd></div>
                    <div><dt>Apellidos</dt><dd>{{ $empleado->apellidos }}</dd></div>
                    <div><dt>Teléfono</dt><dd>{{ $empleado->telefono ?? 'Sin registrar' }}</dd></div>
                    <div><dt>Correo electrónico</dt><dd>{{ $empleado->correo ?? 'Sin registrar' }}</dd></div>
                </dl>
            </section>
        @endif
    </article>
</x-app-layout>
