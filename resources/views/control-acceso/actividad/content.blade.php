<section class="organization-overview security-page">
    <a class="user-admin-path" href="{{ route('control-acceso.index') }}" data-panel-open="control-acceso">Control de acceso</a>
    <header class="organization-heading"><h1>Registro de actividad</h1><p>Consulta los eventos de seguridad de Control de acceso.</p></header>
    @include('control-acceso.security-feedback')

    <form class="companies-toolbar" method="GET" action="{{ route('control-acceso.actividad.index') }}">
        <input class="companies-control" type="search" name="actor" maxlength="100" value="{{ $filtros['actor'] ?? '' }}" aria-label="Buscar responsable" placeholder="Nombre del responsable">
        <select class="companies-control" name="accion" aria-label="Evento">
            <option value="">Todos los eventos</option>
            @foreach ($acciones as $codigo => $texto)
                <option value="{{ $codigo }}" @selected(($filtros['accion'] ?? null) === $codigo)>{{ $texto }}</option>
            @endforeach
        </select>
        <label>Desde <input class="companies-control" type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}"></label>
        <label>Hasta <input class="companies-control" type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}"></label>
        <button class="companies-control">Filtrar</button>
        @if (array_filter($filtros))<a class="companies-control" href="{{ route('control-acceso.actividad.index') }}">Limpiar</a>@endif
    </form>

    <div class="user-admin-card">
        <table class="user-admin-table">
            <thead><tr><th>Evento</th><th>Responsable</th><th>Fecha y hora</th><th>Detalle</th></tr></thead>
            <tbody>
                @forelse ($eventos as $evento)
                    <tr>
                        <td><strong>{{ $acciones[$evento->accion] ?? $evento->accion }}</strong></td>
                        <td>{{ $evento->actor ?? 'Sistema' }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($evento->created_at, 'UTC')->timezone(config('app.business_timezone'))->format('d/m/Y H:i:s') }}</td>
                        <td>
                            <details><summary>Ver detalle</summary>
                                <p>{{ ucfirst($evento->recurso) }} @if ($evento->recurso_id)#{{ $evento->recurso_id }}@endif</p>
                                @foreach (json_decode($evento->detalle, true) ?? [] as $campo => $valor)
                                    <p><strong>{{ ucfirst($campo) }}</strong> {{ is_array($valor) ? json_encode($valor, JSON_UNESCAPED_UNICODE) : ($valor ?? '—') }}</p>
                                @endforeach
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No hay eventos para estos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $eventos->links() }}
    </div>
</section>
