@php
        $showLogin = $showLogin ?? false;
        $modules = [
            'posventa' => ['Posventa', 'headset'],
            'inventario' => ['Inventario', 'box'],
            'compras' => ['Compras', 'cart'],
            'tesoreria' => ['Tesorería', 'coins'],
            'contabilidad' => ['Contabilidad', 'chart'],
        ];
    @endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $showLogin ? 'Iniciar sesión' : 'Portal Interno' }} | Grupo Perdomo</title>
    <link rel="stylesheet" href="{{ asset('brand.css') }}">
    <link rel="stylesheet" href="{{ asset('welcome.css') }}">
</head>
<body @class(['portal', 'portal--login' => $showLogin])>
    <svg class="portal-symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <symbol id="icon-user" viewBox="0 0 24 24">
            <circle cx="12" cy="7" r="4"/><path d="M3 22v-2a5 5 0 0 1 5-5h8a5 5 0 0 1 5 5v2"/>
        </symbol>
        <symbol id="icon-headset" viewBox="0 0 24 24">
            <path d="M3 14v-2a9 9 0 1 1 18 0v2m-2 4a5 5 0 0 1-5 4h-2"/><rect x="2" y="12" width="4" height="6" rx="1.5"/><rect x="18" y="12" width="4" height="6" rx="1.5"/><circle cx="11" cy="22" r="1"/>
        </symbol>
        <symbol id="icon-box" viewBox="0 0 24 24">
            <path d="m12 2 9 5v10l-9 5-9-5V7l9-5Zm0 10v10M3 7l9 5 9-5"/>
        </symbol>
        <symbol id="icon-cart" viewBox="0 0 24 24">
            <path d="M1 3h3l4 13h12l3-10H5"/><circle cx="9" cy="21" r="1.5"/><circle cx="19" cy="21" r="1.5"/>
        </symbol>
        <symbol id="icon-coins" viewBox="0 0 24 24">
            <ellipse cx="16" cy="4.5" rx="6" ry="2.5"/><path d="M10 4.5v7m12-7v12c0 1.38-2.7 2.5-6 2.5h-2m8-10c0 1.38-2.7 2.5-6 2.5m6 1.5c0 1.38-2.7 2.5-6 2.5h-2"/><ellipse cx="8" cy="14" rx="6" ry="2.5"/><path d="M2 14v6c0 1.38 2.7 2.5 6 2.5s6-1.12 6-2.5v-6M2 17c0 1.38 2.7 2.5 6 2.5s6-1.12 6-2.5"/>
        </symbol>
        <symbol id="icon-chart" viewBox="0 0 24 24">
            <path d="M4 20v-5m8 5V9m8 11V4" stroke-width="4"/>
        </symbol>
        <symbol id="icon-entry" viewBox="0 0 24 24">
            <path d="M7 3h13a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7m-5-9h13m-5-5 5 5-5 5"/>
        </symbol>
        <symbol id="icon-grid" viewBox="0 0 24 24">
            <rect x="3" y="3" width="6" height="6" rx="1"/><rect x="15" y="3" width="6" height="6" rx="1"/><rect x="3" y="15" width="6" height="6" rx="1"/><rect x="15" y="15" width="6" height="6" rx="1"/>
        </symbol>
        <symbol id="icon-envelope" viewBox="0 0 24 24">
            <rect x="2" y="4" width="20" height="16" rx="2"/><path d="m3 6 9 7 9-7"/>
        </symbol>
        <symbol id="icon-lock" viewBox="0 0 24 24">
            <rect x="4" y="10" width="16" height="12" rx="2"/><path d="M8 10V6a4 4 0 0 1 8 0v4"/>
        </symbol>
        <symbol id="icon-eye" viewBox="0 0 24 24">
            <path d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>
        </symbol>
        <symbol id="icon-layers" viewBox="0 0 24 24">
            <path d="m2 8 10-5 10 5-10 5-10-5Zm0 5 10 5 10-5M2 18l10 5 10-5"/>
        </symbol>
    </svg>

    <header class="portal-header">
        <div class="portal-header-inner">
            <a class="portal-brand" href="{{ url('/') }}" @guest data-portal-view="home" @endguest aria-label="Grupo Perdomo, inicio">
                <img class="portal-monogram" src="{{ asset('grupo-perdomo-gp-azul.png') }}" alt="" width="80" height="42">
                <span class="portal-wordmark" aria-hidden="true">Grupo<strong>Perdomo</strong></span>
            </a>

            <nav class="portal-nav" aria-label="Navegación principal">
                <a class="portal-current" href="{{ url('/') }}" @guest data-portal-view="home" @endguest @unless ($showLogin) aria-current="page" @endunless>Inicio</a>
                <details class="portal-menu">
                    <summary>Módulos <span class="portal-chevron" aria-hidden="true"></span></summary>
                    <ul>
                        @foreach ($modules as $id => [$name, $icon])
                            <li><a href="{{ url('/') }}#{{ $id }}">{{ $name }}</a></li>
                        @endforeach
                    </ul>
                </details>
                <button class="portal-support" type="button" disabled>
                    <svg class="portal-icon" aria-hidden="true"><use href="#icon-headset"/></svg> Soporte
                </button>
            </nav>

            <a class="portal-session" href="{{ auth()->check() ? route('dashboard') : route('login') }}" @guest data-portal-view="login" @endguest>
                <svg class="portal-icon" aria-hidden="true"><use href="#icon-user"/></svg>
                {{ auth()->check() ? 'Mi cuenta' : 'Iniciar sesión' }}
            </a>
        </div>
    </header>

    <main>
        <section class="portal-hero" aria-labelledby="{{ $showLogin ? 'portal-login-title' : 'portal-title' }}">
            <div class="portal-hero-inner" id="portal-home" @if ($showLogin) hidden @endif>
                <h1 id="portal-title" tabindex="-1">Portal Interno<br>Grupo Perdomo</h1>
                <p class="portal-subtitle">Gestión operativa y administrativa</p>
                <p class="portal-intro">Plataforma de uso interno para posventa,<br class="portal-desktop-break"> inventario, compras, tesorería y contabilidad.</p>

                <div class="portal-actions">
                    <a class="portal-button portal-button-primary" href="{{ auth()->check() ? route('dashboard') : route('login') }}" @guest data-portal-view="login" @endguest>
                        <svg class="portal-icon" aria-hidden="true"><use href="#icon-entry"/></svg>
                        Ingresar al sistema
                    </a>
                    <a class="portal-button portal-button-secondary" href="{{ route('dashboard') }}">
                        <svg class="portal-icon" aria-hidden="true"><use href="#icon-grid"/></svg>
                        Ir al portal
                    </a>
                </div>
            </div>

            @guest
                @include('auth.login-form')
            @endguest

            <svg class="portal-wave" viewBox="0 0 1440 430" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                    <linearGradient id="portal-ribbon" x1="0" y1="1" x2="1" y2=".35" gradientUnits="objectBoundingBox">
                        <stop stop-color="var(--brand-primary)"/><stop offset=".29" stop-color="var(--brand-accent)"/><stop offset=".55" stop-color="var(--brand-navy)"/><stop offset=".84" stop-color="var(--brand-primary)"/><stop offset="1" stop-color="var(--brand-accent)"/>
                    </linearGradient>
                    <linearGradient id="portal-edge" x1="0" x2="1">
                        <stop stop-color="var(--brand-primary)" stop-opacity="0"/><stop offset=".64" stop-color="var(--brand-accent)"/><stop offset=".82" stop-color="var(--brand-white)"/><stop offset="1" stop-color="var(--brand-accent)"/>
                    </linearGradient>
                    <linearGradient id="portal-arc" x1="0" x2="1">
                        <stop stop-color="var(--brand-primary)" stop-opacity=".08"/><stop offset=".48" stop-color="var(--brand-primary)" stop-opacity=".4"/><stop offset="1" stop-color="var(--brand-navy)" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <g class="portal-wave-home">
                    <path fill="url(#portal-arc)" d="M1010 0h390c-172 36-259 145-300 271l-156 34C957 170 965 67 1010 0Z"/>
                    <path fill="var(--brand-primary)" opacity=".30" d="M1180 0h140c-107 48-196 155-238 277l-52 9C1066 161 1111 64 1180 0Z"/>
                    <path fill="url(#portal-ribbon)" d="M499 430c170-132 305-146 463-130 168 17 334-24 478-161v178c-161 105-301 100-488 102-146 1-265-1-453 11Z"/>
                    <path fill="var(--brand-navy)" opacity=".71" d="M600 430c126-90 217-110 330-91 194 32 347 3 510-89v106L600 430Z"/>
                    <path d="M654 420c210-53 370-36 542-107 104-43 182-106 244-173" fill="none" stroke="url(#portal-edge)" stroke-width="2"/>
                    <path fill="var(--brand-light)" d="M0 430c213-51 339-2 529-18 187-16 286-19 452-14 168 6 328-20 459-110v142Z"/>
                </g>
                <g class="portal-wave-login">
                    <path fill="url(#portal-arc)" d="M820 0h480c-177 33-272 120-313 254l-170 58C746 184 758 71 820 0Z"/>
                    <path fill="url(#portal-ribbon)" d="M0 430c209-155 406-123 565-116 253 10 400-88 523-110 158-28 260-61 352-110v247c-173 55-341 66-495 66-382 0-576 5-945 23Z"/>
                    <path fill="var(--brand-navy)" opacity=".72" d="M0 430c257-100 370-83 569-80 282 4 384-74 561-106 144-27 233-66 310-114v241c-206 45-490 46-726 46-259 0-476-5-714 13Z"/>
                    <path d="M38 425c226-70 435-60 626-81 267-28 397-100 462-126 131-53 238-65 314-121" fill="none" stroke="url(#portal-edge)" stroke-width="2"/>
                    <path fill="var(--brand-light)" d="M0 430c215-41 419-11 655-23 141-7 273-42 441-56 141-12 253-47 344-92v171Z"/>
                </g>
            </svg>
        </section>

        <section id="modulos" class="portal-modules" aria-label="Módulos del portal" @if ($showLogin) hidden @endif>
            @foreach ($modules as $id => [$name, $icon])
                <article class="portal-card" id="{{ $id }}">
                    <span class="portal-card-icon">
                        <svg class="portal-icon" aria-hidden="true"><use href="#icon-{{ $icon }}"/></svg>
                    </span>
                    <h2>{{ $name }}</h2>
                </article>
            @endforeach
        </section>
    </main>
    @guest
        <script src="{{ asset('welcome.js') }}" defer></script>
    @endguest
</body>
</html>
