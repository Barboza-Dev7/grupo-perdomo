@php
    $cuenta = $empleado->usuario;
    $tiposEvento = [
        'creada' => 'Cuenta creada y vinculada',
        'vinculada' => 'Cuenta vinculada',
        'bloqueada_por_baja' => 'Acceso bloqueado por baja',
        'desvinculada' => 'Cuenta desvinculada y bloqueada',
        'reactivada' => 'Acceso reactivado',
    ];
@endphp

<section class="site-detail-general" aria-labelledby="employee-access-title">
    @if (session('acceso_status'))
        <p class="companies-feedback" role="status">{{ session('acceso_status') }}</p>
    @endif
    @if ($errors->any())
        <ul class="assignment-errors" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if ($cuenta)
        <h2 id="employee-access-title">Cuenta de acceso</h2>
        <dl class="site-detail-fields">
            <div><dt>Usuario</dt><dd>{{ $cuenta->name }}</dd></div>
            <div><dt>Correo de inicio de sesión</dt><dd>{{ $cuenta->email }}</dd></div>
            <div>
                <dt>Estado de acceso</dt>
                <dd>
                    <span @class(['companies-status', 'companies-status--inactive' => $cuenta->accesoBloqueado()])>
                        {{ $cuenta->accesoBloqueado() ? 'Bloqueado' : 'Habilitado' }}
                    </span>
                </dd>
            </div>
        </dl>
        <div class="employee-access-actions">
            @if ($cuenta->accesoBloqueado() && $empleado->activo)
                <form method="POST" action="{{ route('organizacion.empleados.acceso.reactivate', $empleado) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="companies-primary">Reactivar acceso</button>
                </form>
            @elseif ($cuenta->accesoBloqueado())
                <p class="position-detail-note">Reactiva al empleado antes de habilitar su cuenta.</p>
            @endif
            <details>
                <summary class="companies-control">Desvincular cuenta</summary>
                <form method="POST" action="{{ route('organizacion.empleados.acceso.destroy', $empleado) }}">
                    @csrf
                    @method('DELETE')
                    <p>Se bloqueará la cuenta y se cerrarán sus sesiones.</p>
                    <button type="submit" class="companies-primary">Desvincular y bloquear</button>
                </form>
            </details>
        </div>
    @else
        <div class="employee-access-empty">
            <span class="organization-icon"><x-panel-icon name="shield" /></span>
            <h2 id="employee-access-title">Sin cuenta de acceso</h2>
            <p>{{ $empleado->activo ? 'Este empleado todavía no tiene una cuenta para ingresar a la plataforma.' : 'Activa al empleado para crear o vincular una cuenta.' }}</p>
        </div>
        @if ($empleado->activo)
            <div class="employee-access-forms">
                <details @if (old('operacion') === 'crear') open @endif>
                    <summary class="companies-primary">Crear cuenta de usuario</summary>
                    <form method="POST" action="{{ route('organizacion.empleados.acceso.store', $empleado) }}">
                        @csrf
                        <input type="hidden" name="operacion" value="crear">
                        <div class="companies-form-fields">
                            <div class="companies-field companies-field--wide">
                                <label for="crear-cuenta-correo">Correo de inicio de sesión</label>
                                <input id="crear-cuenta-correo" name="email" type="email" autocomplete="off" maxlength="255"
                                    value="{{ old('operacion') === 'crear' ? old('email') : $empleado->correo }}" required>
                            </div>
                            <div class="companies-field">
                                <label for="crear-cuenta-clave">Contraseña inicial</label>
                                <input id="crear-cuenta-clave" name="password" type="password" autocomplete="new-password" required>
                            </div>
                            <div class="companies-field">
                                <label for="crear-cuenta-confirmar">Confirmar contraseña</label>
                                <input id="crear-cuenta-confirmar" name="password_confirmation" type="password" autocomplete="new-password" required>
                            </div>
                        </div>
                        <button type="submit" class="companies-primary">Crear y vincular</button>
                    </form>
                </details>
                <details @if (old('operacion') === 'vincular') open @endif>
                    <summary class="companies-control">Vincular usuario existente</summary>
                    <form method="POST" action="{{ route('organizacion.empleados.acceso.link', $empleado) }}">
                        @csrf
                        <input type="hidden" name="operacion" value="vincular">
                        <div class="companies-field">
                            <label for="vincular-cuenta-correo">Correo de la cuenta existente</label>
                            <input id="vincular-cuenta-correo" name="email" type="email" autocomplete="off" maxlength="255"
                                value="{{ old('operacion') === 'vincular' ? old('email') : $empleado->correo }}" required>
                        </div>
                        <button type="submit" class="companies-primary">Vincular cuenta</button>
                    </form>
                </details>
            </div>
        @endif
    @endif
</section>

@if ($eventosAcceso->isNotEmpty())
    <section class="site-detail-general" aria-labelledby="employee-access-history-title">
        <h2 id="employee-access-history-title">Historial de acceso</h2>
        <ul class="assignment-history">
            @foreach ($eventosAcceso as $evento)
                <li class="assignment-history-item">
                    <div>
                        <strong>{{ $tiposEvento[$evento->tipo] ?? $evento->tipo }}</strong>
                        <p>{{ $evento->nombre_cuenta }} · {{ $evento->correo_cuenta }}</p>
                        <p>{{ $evento->created_at->timezone(config('app.business_timezone'))->format('d/m/Y H:i') }} · {{ $evento->autor?->name ?? 'Sistema' }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
        @include('organizacion::table-footer', ['records' => $eventosAcceso, 'recordLabel' => 'eventos de acceso'])
    </section>
@endif
