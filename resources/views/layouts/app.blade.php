<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ?? 'Panel general' }} | Grupo Perdomo</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('brand.css') }}">
        <link rel="stylesheet" href="{{ asset('panel.css') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="panel font-sans antialiased">
        @php
            $panelUser = auth()->user();
            $initials = str($panelUser->name)->squish()->explode(' ')->take(2)
                ->map(fn ($word) => str($word)->substr(0, 1)->upper())->implode('');
            $role = $panelUser->getRoleNames()->first();
            $panelTabs = [
                'home' => ['label' => 'Panel general', 'title' => 'Panel general', 'url' => route('dashboard')],
                'profile' => ['label' => 'Mi perfil', 'title' => 'Mi perfil', 'url' => route('profile.edit')],
            ];
            $activeTab = match (true) {
                request()->routeIs('profile.edit') => 'profile',
                request()->routeIs('control-acceso.sesiones.*') => 'sesiones',
                request()->routeIs('control-acceso.actividad.*') => 'actividad',
                request()->routeIs('control-acceso.roles.*') => 'roles',
                request()->routeIs('control-acceso.autorizaciones.*') => 'autorizaciones',
                request()->routeIs('control-acceso.index') => 'control-acceso',
                request()->routeIs('control-acceso.usuarios.*') => 'usuarios',
                request()->routeIs('control-acceso.permisos.index') => 'permisos',
                request()->routeIs('organizacion.index') => 'organizacion',
                request()->routeIs('posventa.index') => 'posventa',
                request()->routeIs('posventa.ordenes.*') => 'ordenes-servicio',
                request()->routeIs('organizacion.empresas.*') => 'empresas',
                request()->routeIs('organizacion.marcas.*') => 'marcas',
                request()->routeIs('organizacion.sedes.*') => 'sedes',
                request()->routeIs('organizacion.areas.*') => 'areas',
                request()->routeIs('organizacion.cargos.*') => 'cargos',
                request()->routeIs('organizacion.asignaciones.index') => 'asignaciones',
                request()->routeIs('organizacion.organigrama.index') => 'organigrama',
                request()->routeIs('organizacion.puestos.*') => 'puestos',
                request()->routeIs('organizacion.empleados.*') => 'empleados',
                default => 'home',
            };

            if ($panelUser->can('administrar-control-acceso') || collect(app(\App\Support\AccesoPorAlcance::class)->alcances($panelUser))->keys()->contains(fn ($p) => str_starts_with($p,'access.'))) {
                $panelTabs['control-acceso'] = [
                    'label' => 'Control de acceso',
                    'title' => 'Control de acceso',
                    'url' => route('control-acceso.index'),
                ];
                foreach (['roles'=>'Roles','autorizaciones'=>'Autorizaciones','sesiones'=>'Sesiones','actividad'=>'Registro de actividad'] as $id => $label) {
                    $panelTabs[$id] = ['label'=>$label,'title'=>$label,'url'=>$activeTab === $id ? request()->fullUrl() : route('control-acceso.'.$id.'.index'),'showInMenu'=>false];
                }
                $panelTabs['usuarios'] = [
                    'label' => 'Usuarios',
                    'title' => $activeTab === 'usuarios' ? (string) ($title ?? 'Usuarios') : 'Usuarios',
                    'url' => $activeTab === 'usuarios' ? request()->fullUrl() : route('control-acceso.usuarios.index'),
                    'showInMenu' => false,
                ];
                $panelTabs['permisos'] = [
                    'label' => 'Permisos',
                    'title' => 'Permisos',
                    'url' => $activeTab === 'permisos' ? request()->fullUrl() : route('control-acceso.permisos.index'),
                    'showInMenu' => false,
                ];
            }

            if (\Illuminate\Support\Facades\Route::has('posventa.index') && $panelUser->hasRole('admin', 'web')) {
                $panelTabs['posventa'] = [
                    'label' => 'Posventa',
                    'title' => 'Posventa',
                    'url' => route('posventa.index'),
                ];
            }

            if (isset($panelTabs['posventa'])) {
                $panelTabs['ordenes-servicio'] = [
                    'label' => 'Órdenes de servicio',
                    'title' => 'Órdenes de servicio',
                    'url' => route('posventa.ordenes.index'),
                    'showInMenu' => false,
                ];
            }

            if (\Illuminate\Support\Facades\Route::has('organizacion.index') && ($panelUser->hasRole('admin') || collect(app(\App\Support\AccesoPorAlcance::class)->alcances($panelUser))->keys()->contains(fn ($p) => str_starts_with($p,'organization.')))) {
                $panelTabs['organizacion'] = [
                    'label' => 'Organización',
                    'title' => 'Organización',
                    'url' => route('organizacion.index'),
                ];
                $panelTabs['empresas'] = [
                    'label' => 'Empresas',
                    'title' => $activeTab === 'empresas' ? (string) ($title ?? 'Empresas') : 'Empresas',
                    'url' => $activeTab === 'empresas' ? request()->fullUrl() : route('organizacion.empresas.index'),
                    'showInMenu' => false,
                ];
                $panelTabs['marcas'] = [
                    'label' => 'Marcas',
                    'title' => $activeTab === 'marcas' ? (string) ($title ?? 'Marcas') : 'Marcas',
                    'url' => $activeTab === 'marcas' ? request()->fullUrl() : route('organizacion.marcas.index'),
                    'showInMenu' => false,
                ];
                $panelTabs['sedes'] = [
                    'label' => 'Sedes',
                    'title' => $activeTab === 'sedes' ? (string) ($title ?? 'Sedes') : 'Sedes',
                    'url' => $activeTab === 'sedes' ? request()->fullUrl() : route('organizacion.sedes.index'),
                    'showInMenu' => false,
                ];
                $panelTabs['areas'] = [
                    'label' => 'Áreas y departamentos',
                    'title' => $activeTab === 'areas' ? (string) ($title ?? 'Áreas y departamentos') : 'Áreas y departamentos',
                    'url' => $activeTab === 'areas' ? request()->fullUrl() : route('organizacion.areas.index'),
                    'showInMenu' => false,
                ];
                $panelTabs['cargos'] = [
                    'label' => 'Cargos',
                    'title' => $activeTab === 'cargos' ? (string) ($title ?? 'Cargos') : 'Cargos',
                    'url' => $activeTab === 'cargos' ? request()->fullUrl() : route('organizacion.cargos.index'),
                    'showInMenu' => false,
                ];
                $panelTabs['empleados'] = [
                    'label' => 'Empleados',
                    'title' => $activeTab === 'empleados' ? (string) ($title ?? 'Empleados') : 'Empleados',
                    'url' => $activeTab === 'empleados' ? request()->fullUrl() : route('organizacion.empleados.index'),
                    'showInMenu' => false,
                ];
                $panelTabs['asignaciones'] = [
                    'label' => 'Asignaciones',
                    'title' => 'Asignaciones laborales',
                    'url' => $activeTab === 'asignaciones' ? request()->fullUrl() : route('organizacion.asignaciones.index'),
                    'showInMenu' => false,
                ];
                $panelTabs['organigrama'] = [
                    'label' => 'Organigrama',
                    'title' => 'Organigrama',
                    'url' => route('organizacion.organigrama.index'),
                    'showInMenu' => false,
                ];
                $panelTabs['puestos'] = [
                    'label' => 'Puestos',
                    'title' => $activeTab === 'puestos' ? (string) ($title ?? 'Puestos') : 'Puestos',
                    'url' => $activeTab === 'puestos' ? request()->fullUrl() : route('organizacion.puestos.index'),
                    'showInMenu' => false,
                ];
            }
            if (!$panelUser->hasRole('admin')) {
                foreach (['usuarios'=>'access.users.view','permisos'=>'access.permissions.view','roles'=>'access.roles.view','autorizaciones'=>'access.authorizations.view','sesiones'=>'access.sessions.view','actividad'=>'access.activity.view'] as $id=>$permiso) {
                    if ($id !== $activeTab && !$panelUser->can($permiso)) {
                        unset($panelTabs[$id]);
                    }
                }
                $alcances = app(\App\Support\AccesoPorAlcance::class)->alcances($panelUser);
                if (!collect($alcances)->keys()->contains(fn ($p) => str_starts_with($p,'organization.'))) {
                    unset($panelTabs['organizacion']);
                }
            }
        @endphp

        <a class="panel-skip-link" href="#panel-main">Saltar al contenido</a>

        <div class="panel-shell" x-data="panelTabs" data-panel-tabs="{{ json_encode($panelTabs) }}"
            data-panel-active="{{ $activeTab }}" data-panel-login="{{ route('login') }}"
            data-panel-storage="{{ hash_hmac('sha256', session()->getId(), config('app.key')) }}"
            @click="follow($event)" @popstate.window="restoreFromHistory()" hx-history="false">
            @include('layouts.navigation')

            <header class="panel-header">
                <a class="panel-header-brand" href="{{ route('dashboard') }}" data-panel-open="home">
                    <img src="{{ asset('grupo-perdomo-gp-azul.png') }}" alt="" width="80" height="42">
                    <span>Grupo Perdomo</span>
                </a>

                <div class="panel-tools">
                    <div class="panel-search">
                        <x-panel-icon name="search" />
                        <input type="search" aria-label="Buscar en el sistema"
                            placeholder="Buscar en el sistema (órdenes, compras, inventario, etc.)" disabled>
                    </div>

                    <button class="panel-control panel-notifications" type="button" aria-label="Notificaciones" disabled>
                        <x-panel-icon name="bell" />
                    </button>

                    <details class="panel-account"
                        @click.outside="$el.open = false"
                        @keydown.escape="if ($el.open) { $el.open = false; $el.querySelector('summary').focus() }">
                        <summary class="panel-control panel-account-toggle" aria-label="Opciones de la cuenta de {{ $panelUser->name }}">
                            <span class="panel-avatar" aria-hidden="true">{{ $initials }}</span>
                            <span class="panel-account-name">{{ $panelUser->name }}</span>
                            <x-panel-icon name="chevron" />
                        </summary>

                        <div class="panel-account-menu">
                            <a href="{{ route('profile.edit') }}" data-panel-open="profile">Mi perfil</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit">Cerrar sesión</button>
                            </form>
                        </div>
                    </details>
                </div>
            </header>

            @include('layouts.panel-tabs')

            <main class="panel-main" id="panel-main" tabindex="-1" x-ref="workspace">
                <section class="panel-tab-page" id="panel-page-{{ $activeTab }}" data-panel-page="{{ $activeTab }}"
                    :role="'tabpanel'" :aria-labelledby="'panel-tab-{{ $activeTab }}'" tabindex="0">
                    {{ $slot }}
                </section>
            </main>
        </div>
    </body>
</html>
