<section class="organization-overview security-page">
    <a class="user-admin-path" href="{{ route('control-acceso.index') }}" data-panel-open="control-acceso">Control de acceso</a>
    <header class="organization-heading"><h1>Sesiones</h1><p>Consulta y cierra las sesiones de la plataforma.</p></header>
    @include('control-acceso.security-feedback')

    @if (!$disponible)
        <p>La gestión de sesiones requiere almacenamiento en la base de datos del proyecto.</p>
    @else
        <x-panel-stats :stats="$stats" label="Resumen de sesiones" />
        <form class="companies-toolbar" method="GET" action="{{ route('control-acceso.sesiones.index') }}">
            <input class="companies-control" type="search" name="buscar" maxlength="100" value="{{ $buscar }}" aria-label="Buscar usuario" placeholder="Nombre o correo">
            <button class="companies-control">Buscar</button>
        </form>
        <div class="user-admin-card">
            <table class="user-admin-table">
                <thead><tr><th>Usuario y dispositivo</th><th>Inicio</th><th>Última actividad</th><th>Acciones</th></tr></thead>
                <tbody>
                    @forelse ($sesiones as $sesion)
                        @php
                            $ua = $sesion->user_agent ?? '';
                            $sistema = match (true) {
                                str_contains($ua, 'Android') => 'Android',
                                str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS / iPadOS',
                                str_contains($ua, 'Windows') => 'Windows',
                                str_contains($ua, 'Macintosh') => 'macOS',
                                str_contains($ua, 'Linux') => 'Linux',
                                default => 'Dispositivo desconocido',
                            };
                            $navegador = match (true) {
                                str_contains($ua, 'Edg') => 'Edge',
                                str_contains($ua, 'OPR') => 'Opera',
                                str_contains($ua, 'Chrome') || str_contains($ua, 'CriOS') => 'Chrome',
                                str_contains($ua, 'Firefox') || str_contains($ua, 'FxiOS') => 'Firefox',
                                str_contains($ua, 'Safari') => 'Safari',
                                default => 'Navegador desconocido',
                            };
                            $inicio = $inicios->get(hash('sha256', $sesion->id));
                            $propia = $sesion->id === request()->session()->getId();
                            $zona = config('app.business_timezone');
                        @endphp
                        <tr>
                            <td><strong>{{ $sesion->name }}</strong><small>{{ $sistema }} · {{ $navegador }}</small><small>{{ $sesion->ip_address ?? 'IP sin registro' }}</small></td>
                            <td>{{ $inicio ? \Illuminate\Support\Carbon::parse($inicio, 'UTC')->timezone($zona)->format('d/m/Y H:i') : 'Sin registro' }}</td>
                            <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($sesion->last_activity, $zona)->format('d/m/Y H:i') }}</td>
                            <td>
                                @if ($propia)
                                    <strong>Sesión actual</strong>
                                @else
                                    @can('access.sessions.revoke')
                                        <form method="POST" action="{{ route('control-acceso.sesiones.revoke', $sesion->user_id) }}" onsubmit="return confirm('¿Cerrar esta sesión? Se restablecerá «Recordarme» para la cuenta.')">
                                            @csrf @method('DELETE')
                                            <input type="hidden" name="sesion" value="{{ \Illuminate\Support\Facades\Crypt::encryptString($sesion->id) }}">
                                            <button class="companies-control">Cerrar sesión</button>
                                        </form>
                                    @endcan
                                @endif
                                @if ((int) $sesion->user_id !== auth()->id())
                                    @can('access.sessions.revoke_all')
                                        <form method="POST" action="{{ route('control-acceso.sesiones.revoke-all', $sesion->user_id) }}" onsubmit="return confirm('¿Cerrar todas las sesiones de esta cuenta?')">
                                            @csrf @method('DELETE')
                                            <button class="companies-control">Cerrar todas</button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No hay sesiones vigentes para esta búsqueda.</td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $sesiones->links() }}
        </div>
    @endif
</section>
