@php
    $secciones = [
        ['organization', 'Usuarios', 'Administra las cuentas de acceso.', 'usuarios'],
        ['shield', 'Roles', 'Agrupa los permisos que se pueden reutilizar.', 'roles'],
        ['key', 'Permisos', 'Consulta las acciones disponibles en el sistema.', 'permisos'],
        ['lock', 'Autorizaciones', 'Consulta roles, alcances y vigencias.', 'autorizaciones'],
        ['monitor', 'Sesiones', 'Consulta y cierra sesiones vigentes.', 'sesiones'],
        ['history', 'Registro de actividad', 'Consulta los eventos de seguridad.', 'actividad'],
    ];
@endphp

<section class="organization-overview" aria-labelledby="control-acceso-title">
    <header class="organization-heading">
        <h1 id="control-acceso-title">Control de acceso</h1>
        <p>Administra la seguridad y las autorizaciones de Grupo Perdomo.</p>
    </header>

    @if(auth()->user()->hasRole('admin')) <x-panel-stats :stats="$stats" label="Resumen de control de acceso" /> @endif

    <h2>Administración de seguridad</h2>
    <ul class="organization-sections">
        @foreach ($secciones as $seccion)
            @php([$icono, $nombre, $descripcion] = $seccion)
            @php($destino = $seccion[3] ?? null)
            @continue(!auth()->user()->hasRole('admin') && !app(\App\Support\AccesoPorAlcance::class)->permite(auth()->user(),match($destino){'usuarios'=>'access.users.view','permisos'=>'access.permissions.view','roles'=>'access.roles.view','autorizaciones'=>'access.authorizations.view','sesiones'=>'access.sessions.view','actividad'=>'access.activity.view',default=>''}))
            <li>
                @if ($destino)
                    <a class="organization-section" href="{{ route('control-acceso.'.$destino.'.index') }}" data-panel-open="{{ $destino }}">
                @else
                    <div class="organization-section">
                @endif
                    <span class="organization-icon"><x-panel-icon :name="$icono" /></span>
                    <div>
                        <h3>{{ $nombre }}</h3>
                        <p>{{ $descripcion }}</p>
                    </div>
                @if ($destino)
                    <span class="organization-chevron"><x-panel-icon name="chevron" /></span>
                    </a>
                @else
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</section>
