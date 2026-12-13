<aside class="panel-sidebar" id="panel-sidebar" :class="{ 'panel-sidebar--open': navigationOpen }"
    @click.outside="navigationOpen = false"
    @keydown.escape.window="if (navigationOpen) { navigationOpen = false; $refs.navigationToggle.focus() }">
    <button class="panel-brand" type="button" x-ref="navigationToggle" aria-controls="panel-navigation"
        aria-label="Expandir menú" :aria-label="navigationOpen ? 'Contraer menú' : 'Expandir menú'"
        aria-expanded="false" :aria-expanded="navigationOpen"
        :title="navigationOpen ? 'Contraer menú' : 'Expandir menú'" @click="navigationOpen = !navigationOpen">
        <img src="{{ asset('grupo-perdomo-gp-sidebar-azul.png') }}" alt="" width="80" height="42">
        <span class="panel-brand-name" aria-hidden="true">Grupo<strong>Perdomo</strong></span>
        <x-panel-icon name="chevron" />
    </button>

    <nav class="panel-navigation" id="panel-navigation" aria-label="Secciones del panel">
        <ul>
            <li>
                <a class="panel-nav-item" href="{{ route('dashboard') }}" data-panel-open="home"
                    :aria-current="active === 'home' ? 'page' : null" aria-label="Inicio" title="Inicio"
                    @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                    <x-panel-icon name="home" />
                    <span class="panel-nav-label">Inicio</span>
                </a>
            </li>
            @if (isset($panelTabs['organizacion']) || isset($panelTabs['control-acceso']))
                <li class="panel-navigation-heading panel-nav-label">Administración</li>
            @endif
            @if (isset($panelTabs['organizacion']))
                <li>
                    <a class="panel-nav-item" href="{{ $panelTabs['organizacion']['url'] }}" data-panel-open="organizacion"
                        :aria-current="['organizacion', 'empresas', 'marcas', 'sedes', 'areas', 'cargos', 'empleados', 'asignaciones', 'organigrama', 'puestos'].includes(active) ? 'page' : null"
                        aria-label="Organización" title="Organización" @if (request()->routeIs('organizacion.*')) aria-current="page" @endif>
                        <x-panel-icon name="organization" />
                        <span class="panel-nav-label">Organización</span>
                    </a>
                </li>
            @endif
            @if (isset($panelTabs['control-acceso']))
                <li>
                    <a class="panel-nav-item" href="{{ $panelTabs['control-acceso']['url'] }}" data-panel-open="control-acceso"
                        :aria-current="['control-acceso', 'usuarios', 'permisos', 'roles', 'autorizaciones', 'sesiones', 'actividad'].includes(active) ? 'page' : null" aria-label="Control de acceso" title="Control de acceso"
                        @if (request()->routeIs('control-acceso.*')) aria-current="page" @endif>
                        <x-panel-icon name="shield" />
                        <span class="panel-nav-label">Control de acceso</span>
                    </a>
                </li>
            @endif
            @if (isset($panelTabs['posventa']))
                <li class="panel-navigation-heading panel-nav-label">Operaciones</li>
                <li>
                    <a class="panel-nav-item" href="{{ $panelTabs['posventa']['url'] }}" data-panel-open="posventa"
                        :aria-current="['posventa', 'ordenes-servicio'].includes(active) ? 'page' : null" aria-label="Posventa" title="Posventa"
                        @if (request()->routeIs('posventa.*')) aria-current="page" @endif>
                        <x-panel-icon name="headset" />
                        <span class="panel-nav-label">Posventa</span>
                    </a>
                </li>
            @endif
        </ul>
    </nav>

    <div class="panel-sidebar-footer">
        <a class="panel-avatar" href="{{ route('profile.edit') }}" data-panel-open="profile" aria-label="Mi perfil" title="Mi perfil">{{ $initials }}</a>
        <div class="panel-sidebar-user">
            <strong>{{ $panelUser->name }}</strong>
            @if ($role)
                <span>{{ $role === 'admin' ? 'Administrador del sistema' : str($role)->headline() }}</span>
            @endif
        </div>
        <form class="panel-sidebar-session" method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="panel-sidebar-logout" type="submit" aria-label="Cerrar sesión">
                <x-panel-icon name="logout" />
            </button>
        </form>
    </div>
</aside>
