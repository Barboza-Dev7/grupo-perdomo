@php
    $puedeConfigurar = auth()->user()->can('organization.sedes.configure', $sede);
    $presentada = old('configuracion_presentada') === '1';
    $seleccion = [];
    $nombres = [];

    foreach ($configuracion as $campo => $grupo) {
        $activos = $grupo['registros']->where('activo', true);
        $nombres[$campo] = $activos->pluck('nombre', 'id')->all();
        $ids = $presentada ? old($campo, []) : $grupo['asignadas']->all();
        $seleccion[$campo] = collect(is_array($ids) ? $ids : [])
            ->filter(fn ($id) => is_int($id) || is_string($id))
            ->map(fn ($id) => (string) $id)
            ->intersect(array_map('strval', array_keys($nombres[$campo])))
            ->values()
            ->all();
    }
@endphp

<section class="site-detail-general site-configuration" aria-labelledby="site-configuration-title">
    <h2 id="site-configuration-title">Configuración organizacional</h2>

    @if (session('sede_configuracion_status'))
        <p class="companies-feedback" role="status">{{ session('sede_configuracion_status') }}</p>
    @endif

    <form method="POST" action="{{ route('organizacion.sedes.configuracion.update', $sede) }}" data-panel-draft
        x-data="{ seleccion: @js($seleccion), nombres: @js($nombres), resumen(campo) {
            return this.seleccion[campo].map(id => this.nombres[campo][id]).filter(Boolean).join(', ') || 'Ninguna';
        } }">
        @csrf
        @method('PATCH')
        <input type="hidden" name="configuracion_presentada" value="1">

        <div class="site-configuration-grid">
            @foreach ($configuracion as $campo => $grupo)
                @php($error = $errors->first($campo) ?: $errors->first($campo.'.*'))
                <fieldset class="site-configuration-group">
                    <legend>{{ $grupo['titulo'] }}</legend>

                    <div class="site-configuration-options">
                        @forelse ($grupo['registros'] as $registro)
                            <label class="site-configuration-option">
                                @if ($registro->activo)
                                    <input type="checkbox" name="{{ $campo }}[]" value="{{ $registro->id }}"
                                        x-model="seleccion.{{ $campo }}"
                                        @checked(in_array((string) $registro->id, $seleccion[$campo], true))
                                        @disabled(! $puedeConfigurar)
                                        @if ($error) aria-describedby="configuracion-{{ $campo }}-error" @endif>
                                @else
                                    <input type="checkbox" checked disabled>
                                @endif
                                <span>
                                    {{ $registro->nombre }}
                                    @unless ($registro->activo)
                                        <small>Inactiva en el catálogo</small>
                                    @endunless
                                </span>
                            </label>
                        @empty
                            <p class="site-configuration-empty">No hay {{ $campo === 'areas' ? 'áreas activas' : 'marcas activas' }} en el catálogo.</p>
                        @endforelse
                    </div>

                    @if ($error)
                        <p id="configuracion-{{ $campo }}-error" class="companies-field-error" role="alert">{{ $error }}</p>
                    @endif
                </fieldset>
            @endforeach
        </div>

        <div class="site-configuration-result">
            <h3>Configuración resultante</h3>
            <dl aria-live="polite">
                @foreach (['areas' => 'Áreas', 'marcas' => 'Marcas'] as $campo => $etiqueta)
                    <div>
                        <dt>{{ $etiqueta }}</dt>
                        <dd data-configuration-summary="{{ $campo }}" x-text="resumen('{{ $campo }}')">
                            {{ collect($seleccion[$campo])->map(fn ($id) => $nombres[$campo][$id])->join(', ') ?: 'Ninguna' }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>

        @if ($puedeConfigurar)
            <div class="site-configuration-actions">
                <button class="companies-primary" type="submit">Guardar configuración</button>
            </div>
        @endif
    </form>
</section>
