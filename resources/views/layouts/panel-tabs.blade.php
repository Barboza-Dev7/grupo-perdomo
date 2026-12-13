<div class="panel-tabbar" x-cloak>
    <div class="panel-tab-strip" role="tablist" aria-label="Pestañas del panel">
        <template x-for="id in tabs" :key="id">
            <div class="panel-tab" :class="{ 'panel-tab--active': id === active }" role="presentation">
                <button class="panel-tab-select" type="button" role="tab"
                    :id="'panel-tab-' + id" :aria-controls="id === active ? 'panel-page-' + id : null"
                    :aria-selected="id === active" :tabindex="id === active ? 0 : -1"
                    @click="activate(id)"
                    @keydown.left.prevent="focusTab(tabs[(tabs.indexOf(id) + tabs.length - 1) % tabs.length])"
                    @keydown.right.prevent="focusTab(tabs[(tabs.indexOf(id) + 1) % tabs.length])"
                    @keydown.home.prevent="focusTab(tabs[0])" @keydown.end.prevent="focusTab(tabs.at(-1))"
                    @keydown.delete.prevent="closeTab(id)">
                    <template x-if="id === 'home'"><x-panel-icon name="home" /></template>
                    <template x-if="id === 'profile'"><x-panel-icon name="user" /></template>
                    <template x-if="id === 'sesiones'"><x-panel-icon name="monitor" /></template>
                    <template x-if="id === 'actividad'"><x-panel-icon name="history" /></template>
                    <template x-if="id === 'roles'"><x-panel-icon name="shield" /></template>
                    <template x-if="id === 'autorizaciones'"><x-panel-icon name="lock" /></template>
                    <template x-if="id === 'usuarios'"><x-panel-icon name="organization" /></template>
                    <template x-if="id === 'permisos'"><x-panel-icon name="key" /></template>
                    <template x-if="id === 'control-acceso'"><x-panel-icon name="shield" /></template>
                    <template x-if="id === 'organizacion'"><x-panel-icon name="organization" /></template>
                    <template x-if="id === 'posventa'"><x-panel-icon name="headset" /></template>
                    <template x-if="id === 'ordenes-servicio'"><x-panel-icon name="reports" /></template>
                    <template x-if="id === 'empresas'"><x-panel-icon name="building" /></template>
                    <template x-if="id === 'marcas'"><x-panel-icon name="tag" /></template>
                    <template x-if="id === 'sedes'"><x-panel-icon name="pin" /></template>
                    <template x-if="id === 'areas'"><x-panel-icon name="layers" /></template>
                    <template x-if="id === 'cargos'"><x-panel-icon name="briefcase" /></template>
                    <template x-if="id === 'empleados'"><x-panel-icon name="organization" /></template>
                    <template x-if="id === 'asignaciones'"><x-panel-icon name="hierarchy" /></template>
                    <template x-if="id === 'organigrama' || id === 'puestos'"><x-panel-icon name="hierarchy" /></template>
                    <span x-text="routes[id].label"></span>
                </button>
                <template x-if="id !== 'home'">
                    <button class="panel-tab-close" type="button" :aria-label="'Cerrar ' + routes[id].label"
                        @click="closeTab(id)">
                        <x-panel-icon name="close" />
                    </button>
                </template>
            </div>
        </template>
    </div>

    <details class="panel-tab-menu" @click.outside="$el.open = false"
        @keydown.escape="if ($el.open) { $event.stopPropagation(); $el.open = false; $el.querySelector('summary').focus() }">
        <summary class="panel-control" aria-label="Abrir pestaña" title="Abrir pestaña">
            <x-panel-icon name="plus" />
        </summary>
        <ul>
            @foreach ($panelTabs as $id => $tab)
                @continue(! ($tab['showInMenu'] ?? true))
                <li><a href="{{ $tab['url'] }}" data-panel-open="{{ $id }}">{{ $tab['label'] }}</a></li>
            @endforeach
        </ul>
    </details>
</div>

<template x-ref="tabLoading">
    <p class="panel-tab-status" role="status">Cargando…</p>
</template>
<template x-ref="tabError">
    <div class="panel-tab-status" role="alert">
        <p>No se pudo cargar esta pestaña.</p>
        <button class="panel-control" type="button" data-panel-retry>Reintentar</button>
    </div>
</template>
