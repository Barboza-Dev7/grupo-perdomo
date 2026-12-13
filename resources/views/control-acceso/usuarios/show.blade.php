<x-app-layout>
    <x-slot:title>{{ $usuario->name }}</x-slot:title>

    <section class="organization-overview user-admin" aria-labelledby="usuario-title">
        <header class="user-admin-heading">
            <div class="organization-heading">
                <h1 id="usuario-title">{{ $usuario->name }}</h1>
                <p>{{ $usuario->email }}</p>
            </div>
            <a class="companies-primary user-admin-back" href="{{ route('control-acceso.usuarios.index') }}">
                <x-panel-icon name="chevron" />
                Volver a la lista de usuarios
            </a>
        </header>
        <nav class="site-detail-sections user-admin-secciones" aria-label="Secciones de la cuenta">
            <a href="{{ route('control-acceso.usuarios.show', $usuario) }}" aria-current="page">General</a>
            @can('access.authorizations.view')<a href="{{ route('control-acceso.autorizaciones.index',['usuario'=>$usuario->id]) }}">Autorizaciones</a>@endcan
            @can('access.sessions.view')
                <a href="{{ route('control-acceso.sesiones.index', ['buscar' => $usuario->email]) }}">Sesiones</a>
            @endcan
            @can('access.activity.view')
                <a href="{{ route('control-acceso.actividad.index', ['actor' => $usuario->name]) }}">Actividad</a>
            @endcan
        </nav>
        @include('control-acceso.usuarios.feedback')

        <div class="user-admin-detail-grid">
            <section class="user-admin-card" aria-labelledby="usuario-general-title">
                <h2 id="usuario-general-title">Datos de acceso</h2>
                @can('access.users.update')<form method="POST" action="{{ route('control-acceso.usuarios.update', $usuario) }}">
                    @csrf
                    @method('PATCH')
                    <div class="companies-form-fields">
                        <div class="companies-field">
                            <label for="usuario-nombre">Nombre</label>
                            <input id="usuario-nombre" name="name" value="{{ old('name', $usuario->name) }}" maxlength="255" required>
                        </div>
                        <div class="companies-field">
                            <label for="usuario-correo">Correo</label>
                            <input id="usuario-correo" name="email" type="email" value="{{ old('email', $usuario->email) }}" maxlength="255" required>
                        </div>
                    </div>
                    <button type="submit" class="companies-primary">Guardar cambios</button>
                </form>@endcan
                <dl class="site-detail-fields">
                    <div><dt>Cuenta creada</dt><dd>{{ $usuario->created_at?->timezone(config('app.business_timezone'))->format('d/m/Y H:i') ?? 'Sin registro' }}</dd></div>
                    <div><dt>Último inicio de sesión</dt><dd>{{ $usuario->ultimo_acceso_en?->timezone(config('app.business_timezone'))->format('d/m/Y H:i') ?? 'Sin registro' }}</dd></div>
                </dl>
            </section>

            <section class="user-admin-card" aria-labelledby="usuario-estado-title">
                <h2 id="usuario-estado-title">Estado de la cuenta</h2>
                <p @class(['user-admin-status', 'is-blocked' => $usuario->accesoBloqueado()])>{{ $usuario->accesoBloqueado() ? 'Bloqueado' : 'Activo' }}</p>
                @if ($usuario->accesoBloqueado())
                    <dl class="site-detail-fields">
                        <div><dt>Bloqueado desde</dt><dd>{{ $usuario->acceso_bloqueado_en->timezone(config('app.business_timezone'))->format('d/m/Y H:i') }}</dd></div>
                        <div><dt>Bloqueado por</dt><dd>{{ $usuario->bloqueadoPor?->name ?? 'Sin registro' }}</dd></div>
                        <div><dt>Motivo</dt><dd>{{ $usuario->motivo_bloqueo ?? 'Sin registro' }}</dd></div>
                    </dl>
                    @if ($usuario->empleado && ! $usuario->empleado->activo)
                        <p>Reactiva al empleado en Organización para habilitar la cuenta.</p>
                    @elseif(auth()->user()->can('access.users.enable'))
                        <form method="POST" action="{{ route('control-acceso.usuarios.enable', $usuario) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="companies-primary">Habilitar acceso</button>
                        </form>
                    @endif
                @elseif(auth()->user()->can('access.users.block'))
                    <details @if (old('motivo_bloqueo') !== null) open @endif>
                        <summary class="companies-control">Bloquear acceso</summary>
                        <form method="POST" action="{{ route('control-acceso.usuarios.block', $usuario) }}">
                            @csrf
                            @method('PATCH')
                            <p>Se cerrarán las sesiones del usuario. Su ficha laboral se conserva.</p>
                            <div class="companies-field">
                                <label for="usuario-motivo">Motivo del bloqueo</label>
                                <textarea id="usuario-motivo" name="motivo_bloqueo" rows="2" maxlength="1000" required>{{ old('motivo_bloqueo') }}</textarea>
                            </div>
                            <button type="submit" class="companies-primary">Confirmar bloqueo</button>
                        </form>
                    </details>
                @endif
            </section>

            <section class="user-admin-card" aria-labelledby="usuario-empleado-title">
                <h2 id="usuario-empleado-title">Empleado vinculado</h2>
                @if ($usuario->empleado)
                    <a class="employee-profile-link" href="{{ route('organizacion.empleados.show', $usuario->empleado) }}">{{ $usuario->empleado->nombreCompleto() }}</a>
                @elseif ($empleados->isNotEmpty() && auth()->user()->can('access.users.link'))
                    <form method="POST" action="{{ route('control-acceso.usuarios.link', $usuario) }}">
                        @csrf
                        @method('PATCH')
                        @include('control-acceso.usuarios.empleado-select', ['obligatorio' => true])
                        <button type="submit" class="companies-primary">Vincular empleado</button>
                    </form>
                @else
                    <p>Sin empleado vinculado. No hay empleados activos disponibles.</p>
                @endif
            </section>

            <section class="user-admin-card" aria-labelledby="usuario-clave-title">
                <h2 id="usuario-clave-title">Recuperación de contraseña</h2>
                <p>Envía al usuario un enlace para elegir una nueva contraseña.</p>
                @if (config('mail.default') === 'log')
                    <p class="companies-field-help">El envío requiere configurar el correo de este entorno.</p>
                @elseif(auth()->user()->can('access.users.reset_password'))
                    <form method="POST" action="{{ route('control-acceso.usuarios.reset', $usuario) }}">
                        @csrf
                        <button type="submit" class="companies-control">Enviar enlace de recuperación</button>
                    </form>
                @endif
            </section>
        </div>
    </section>
</x-app-layout>
