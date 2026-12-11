@php
    $filtros = [
        'empresa' => ['Empresa', 'Todas'],
        'sede' => ['Sede', 'Todas'],
        'marca' => ['Marca', 'Todas'],
        'area' => ['Área', 'Todas'],
        'departamento' => ['Departamento', 'Todos'],
        'cargo' => ['Cargo', 'Todos'],
        'ocupacion' => ['Ocupación', 'Todas'],
    ];
@endphp

<section class="organization-overview org-chart" aria-labelledby="organigrama-title">
    <header class="organization-heading">
        <h1 id="organigrama-title">Organigrama</h1>
        <p>Consulta la estructura jerárquica, sus ocupantes y las vacantes del grupo.</p>
    </header>

    @if ($organigrama['nodos'] === [])
        <div class="companies-card org-chart-empty">
            <x-panel-icon name="hierarchy" />
            <h2>No hay puestos registrados</h2>
            <p>Crea la primera plaza para comenzar a definir la estructura.</p>
            <a class="companies-control" href="{{ route('organizacion.puestos.index') }}">Ver puestos</a>
        </div>
    @else
        <div x-data="organigrama" data-organigrama="{{ \Illuminate\Support\Js::encode($organigrama) }}">
            <form class="companies-card org-chart-filters" @submit.prevent="buscarEmpleado()" aria-label="Filtros del organigrama">
                @foreach ($filtros as $campo => [$etiqueta, $todas])
                    <div class="companies-field">
                        <label for="org-filtro-{{ $campo }}">{{ $etiqueta }}</label>
                        <select id="org-filtro-{{ $campo }}" x-model="filtros.{{ $campo }}"
                            @change="cambiarFiltro('{{ $campo }}', $event.target.value)">
                            <option value="">{{ $todas }}</option>
                            <template x-for="opcion in opciones.{{ $campo }}" :key="opcion.id">
                                <option :value="opcion.id" x-text="opcion.nombre"></option>
                            </template>
                        </select>
                    </div>
                @endforeach

                <div class="companies-field org-chart-search">
                    <label for="org-buscar">Puesto u ocupante</label>
                    <div class="companies-search">
                        <x-panel-icon name="search" />
                        <input id="org-buscar" type="search" placeholder="Buscar puesto o empleado" maxlength="100" x-model="consulta">
                    </div>
                </div>
                <div class="org-chart-filter-actions">
                    <button type="submit" class="companies-primary">Buscar</button>
                    <button type="button" class="companies-control" @click="limpiarFiltros()">Limpiar</button>
                </div>
            </form>

            <section class="companies-card org-chart-viewer" x-ref="visualizador" aria-label="Visualizador del organigrama"
                :class="{ 'is-fullscreen': vistaAmpliada }"
                @fullscreenchange.document="pantallaCompleta = document.fullscreenElement === $refs.visualizador"
                @keydown.escape.window="vistaAmpliada = false">
                <div class="org-chart-toolbar">
                    <div class="org-chart-controls" role="group" aria-label="Zoom y posición">
                        <button class="companies-control org-chart-icon-control" type="button" aria-label="Alejar" title="Alejar"
                            @click="cambiarZoom(1 / 1.2)">−</button>
                        <output class="org-chart-zoom" x-text="porcentaje" aria-label="Zoom">100%</output>
                        <button class="companies-control org-chart-icon-control" type="button" aria-label="Acercar" title="Acercar"
                            @click="cambiarZoom(1.2)">+</button>
                        <button class="companies-control" type="button" @click="centrar()">Centrar</button>
                        <button class="companies-control" type="button" @click="ajustar()">Ajustar</button>
                    </div>
                    <div class="org-chart-controls" role="group" aria-label="Ramas y pantalla">
                        <button class="companies-control" type="button" @click="expandirTodo()">Expandir todo</button>
                        <button class="companies-control" type="button" @click="contraerTodo()">Contraer todo</button>
                        <button class="companies-control" type="button" @click="alternarPantallaCompleta()"
                            :aria-pressed="enPantallaCompleta.toString()" x-text="enPantallaCompleta ? 'Salir de pantalla completa' : 'Pantalla completa'">
                            Pantalla completa
                        </button>
                    </div>
                </div>

                <div class="org-chart-status">
                    <p role="status" aria-live="polite" x-text="mensaje"></p>
                    <div class="org-chart-controls" x-cloak x-show="buscando && total > 1" role="group" aria-label="Resultados de la búsqueda">
                        <button class="companies-control" type="button" @click="siguienteResultado(-1)">Anterior</button>
                        <button class="companies-control" type="button" @click="siguienteResultado(1)">Siguiente</button>
                    </div>
                </div>

                <div class="org-chart-empty" x-cloak x-show="total === 0">
                    <x-panel-icon name="search" />
                    <h2>No hay resultados</h2>
                    <p>Prueba con otro nombre o ajusta los filtros.</p>
                </div>

                <div class="org-chart-viewport" x-ref="viewport" tabindex="0" role="region" aria-label="Árbol de supervisión"
                    aria-describedby="org-chart-ayuda" x-show="total > 0"
                    @pointerdown="empezarArrastre($event)" @pointermove="arrastrar($event)"
                    @pointerup="terminarArrastre()" @pointercancel="terminarArrastre()" @lostpointercapture="terminarArrastre()"
                    @wheel.ctrl.prevent="zoomConRueda($event)">
                    <div class="org-chart-stage" x-ref="stage">
                        <div class="org-chart-scene" x-ref="scene"></div>
                    </div>
                </div>
                <p id="org-chart-ayuda" class="org-chart-help" x-show="total > 0">Arrastra el área para desplazarte o usa las barras de desplazamiento.</p>
            </section>

            <template x-ref="tarjeta">
                <article class="org-chart-node">
                    <a class="org-chart-person" data-perfil>
                        <span class="org-chart-avatar">
                            <span data-iniciales aria-hidden="true"></span>
                            <img data-foto alt="" width="42" height="42" loading="lazy" decoding="async" hidden>
                        </span>
                        <span class="org-chart-person-text">
                            <strong data-nombre></strong>
                            <span data-cargo></span>
                            <span data-empresa></span>
                        </span>
                    </a>
                    <div class="org-chart-occupation">
                        <span data-ocupacion></span>
                        <a class="employee-profile-link" data-ocupante hidden></a>
                    </div>
                    <p class="org-chart-root-status" data-provisional hidden></p>
                    <div class="org-chart-node-footer">
                        <span data-subordinados></span>
                        <button type="button" class="org-chart-toggle" data-rama hidden>
                            <x-panel-icon name="chevron" />
                        </button>
                    </div>
                </article>
            </template>
        </div>
    @endif
</section>
