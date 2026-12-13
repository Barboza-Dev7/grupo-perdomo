<article class="site-detail" aria-labelledby="site-detail-title">
    <header class="site-detail-header">
        <a class="site-detail-back" href="{{ route('organizacion.sedes.index') }}">
            <x-panel-icon name="chevron" /> Volver a Sedes
        </a>

        <div class="site-detail-identity">
            <span class="organization-icon"><x-panel-icon name="building" /></span>
            <div>
                <h1 id="site-detail-title">{{ $sede->nombre }}</h1>
                <p>{{ $sede->empresa->razon_social }} · {{ $sede->departamento }}, {{ $sede->ciudad }}</p>
                <span @class(['companies-status', 'companies-status--inactive' => ! $sede->activo])>
                    {{ $sede->activo ? 'Sede activa' : 'Sede inactiva' }}
                </span>
            </div>
        </div>

        <nav class="site-detail-sections" aria-label="Secciones de la ficha">
            <a href="{{ route('organizacion.sedes.show', $sede) }}" @unless (isset($configuracion) || isset($personal)) aria-current="page" @endunless>General</a>
            <a href="{{ route('organizacion.sedes.configuracion', $sede) }}" @isset($configuracion) aria-current="page" @endisset>Configuración</a>
            <a href="{{ route('organizacion.sedes.personal', $sede) }}" @isset($personal) aria-current="page" @endisset>Personal</a>
        </nav>
    </header>

    @isset($configuracion)
        @include('organizacion::sedes.configuracion')
    @elseif (isset($personal))
        @include('organizacion::sedes.personal')
    @else
        <section class="site-detail-general" aria-labelledby="site-general-title">
            <h2 id="site-general-title">Información general</h2>

            <dl class="site-detail-fields">
                <div>
                    <dt>Nombre</dt>
                    <dd>{{ $sede->nombre }}</dd>
                </div>
                <div>
                    <dt>Empresa</dt>
                    <dd>{{ $sede->empresa->razon_social }}</dd>
                </div>
                <div>
                    <dt>Departamento</dt>
                    <dd>{{ $sede->departamento }}</dd>
                </div>
                <div>
                    <dt>Ciudad</dt>
                    <dd>{{ $sede->ciudad }}</dd>
                </div>
                <div>
                    <dt>Dirección</dt>
                    <dd>{{ $sede->direccion }}</dd>
                </div>
                <div>
                    <dt>Teléfono</dt>
                    <dd>{{ $sede->telefono ?? 'Sin registrar' }}</dd>
                </div>
                <div>
                    <dt>Estado</dt>
                    <dd>{{ $sede->activo ? 'Activa' : 'Inactiva' }}</dd>
                </div>
                <div>
                    <dt>Fecha de registro</dt>
                    <dd>{{ $sede->created_at?->format('d/m/Y') ?? 'Sin registrar' }}</dd>
                </div>
            </dl>
        </section>

        <section class="site-detail-general site-photo-section" aria-labelledby="site-photo-title">
            <div class="site-photo-heading">
                <h2 id="site-photo-title">Foto de la sede</h2>
                @can('update', $sede)
                    <a class="companies-control" href="{{ route('organizacion.sedes.edit', $sede) }}#sede-foto">
                        <x-panel-icon name="pencil" /> {{ $sede->foto ? 'Cambiar foto' : 'Añadir foto' }}
                    </a>
                @endcan
            </div>

            @if ($sede->foto)
                @include('organizacion::sedes.foto')
            @else
                <p class="site-photo-empty">Todavía no hay una foto de esta sede.</p>
            @endif
        </section>
    @endisset
</article>
