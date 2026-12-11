@php
    $secciones = [
        ['organization', 'Usuarios', 'Administra las cuentas de acceso.'],
        ['shield', 'Roles', 'Agrupa los permisos que se pueden reutilizar.'],
        ['key', 'Permisos', 'Define las acciones disponibles en el sistema.'],
        ['lock', 'Autorizaciones', 'Consulta roles, alcances y vigencias.'],
        ['monitor', 'Sesiones', 'Consulta las sesiones activas.'],
        ['history', 'Registro de actividad', 'Consulta el historial de acciones de usuarios.'],
    ];
@endphp

<section class="organization-overview" aria-labelledby="control-acceso-title">
    <header class="organization-heading">
        <h1 id="control-acceso-title">Control de acceso</h1>
        <p>Administra la seguridad y las autorizaciones de Grupo Perdomo.</p>
    </header>

    <x-panel-stats :stats="$stats" label="Resumen de control de acceso" />

    <h2>Administración de seguridad</h2>
    <ul class="organization-sections">
        @foreach ($secciones as [$icono, $nombre, $descripcion])
            <li class="organization-section">
                <span class="organization-icon"><x-panel-icon :name="$icono" /></span>
                <div>
                    <h3>{{ $nombre }}</h3>
                    <p>{{ $descripcion }}</p>
                </div>
            </li>
        @endforeach
    </ul>
</section>
