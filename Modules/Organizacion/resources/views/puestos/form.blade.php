@php
    $editando = $puesto->exists;
    $titulo = $editando ? 'Editar puesto' : 'Nuevo puesto';
    $textoAnterior = fn ($campo, $valor) => is_scalar($anterior = old($campo, $valor)) ? (string) $anterior : '';
    $estado = $textoAnterior('activo', $puesto->activo ? '1' : '0');
    $empresa = $textoAnterior('empresa_id', $puesto->empresa_id);
    $sede = $textoAnterior('sede_id', $puesto->sede_id);
    $cargo = $textoAnterior('cargo_id', $puesto->cargo_id);
    $superior = $textoAnterior('puesto_superior_id', $puesto->puesto_superior_id);
    $cobertura = $textoAnterior('cobertura', $puesto->cobertura);
    $idsAnteriores = fn ($campo, $valor) => collect((array) old($campo, $valor))
        ->filter(fn ($id) => is_scalar($id))->map(fn ($id) => (string) $id)->values()->all();
    $empresasSeleccionadas = $idsAnteriores('empresas_cobertura', $puesto->empresasCobertura->modelKeys());
    $sedesIniciales = $puesto->sedesCobertura->modelKeys();
    if ($puesto->empresasCobertura->isEmpty() && $puesto->sede_id) {
        $sedesIniciales = [$puesto->sede_id];
    }
    $sedesSeleccionadas = $idsAnteriores('sedes_cobertura', session()->hasOldInput() ? [] : $sedesIniciales);
    $todaEmpresa = (bool) old('toda_empresa', ! session()->hasOldInput() && $puesto->exists && $cobertura === 'empresa'
        && $puesto->sede_id && $puesto->empresasCobertura->isNotEmpty() && $puesto->sedesCobertura->isEmpty());
    $mapaCobertura = app(\Modules\Organizacion\Support\CoberturaPuesto::class);
    $catalogoSedes = $sedes->map(fn ($sede) => [
        'id' => (string) $sede->id, 'empresa' => (string) $sede->empresa_id, 'nombre' => $sede->nombre,
        'areas' => $sede->areas->pluck('id')->map(fn ($id) => (string) $id)->all(),
    ]);
    $catalogoCargos = $cargos->map(fn ($cargo) => [
        'id' => (string) $cargo->id, 'areaId' => (string) $cargo->area_id, 'nombre' => $cargo->nombre,
        'area' => $cargo->area->nombre, 'departamento' => $cargo->departamento?->nombre,
    ]);
    $catalogoSuperiores = $superiores->map(fn ($superior) => [
        'id' => (string) $superior->id, 'nombre' => $superior->nombre.' · '.$superior->etiquetaCobertura(),
        'alcance' => ($mapa = $mapaCobertura->mapa($superior)) === null ? null : (object) $mapa,
    ]);
@endphp

<x-app-layout>
    <x-slot:title>{{ $titulo }}</x-slot:title>
    <section class="organization-overview" aria-labelledby="puesto-form-title">
        <header class="organization-heading">
            <h1 id="puesto-form-title">{{ $titulo }}</h1>
            <p>Define la plaza laboral y su dependencia jerárquica.</p>
        </header>

        <form class="companies-card companies-form" method="POST"
            action="{{ $editando ? route('organizacion.puestos.update', $puesto) : route('organizacion.puestos.store') }}"
            data-panel-draft x-data="formularioPuesto" @input="nombres = []"
            data-catalogos="{{ \Illuminate\Support\Js::encode(['sedes' => $catalogoSedes, 'cargos' => $catalogoCargos, 'superiores' => $catalogoSuperiores]) }}"
            data-inicial="{{ \Illuminate\Support\Js::encode(compact('empresa', 'sede', 'cargo', 'superior', 'cobertura', 'empresasSeleccionadas', 'sedesSeleccionadas', 'todaEmpresa')) }}">
            @csrf
            @if ($editando)
                @method('PATCH')
            @endif
            @if ($errors->any())
                <ul class="assignment-errors" role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            @endif

            <div class="companies-form-fields">
                <div class="companies-field companies-field--wide">
                    <label for="puesto-cobertura">Cobertura del puesto</label>
                    <select id="puesto-cobertura" name="cobertura" x-model="cobertura" @change="cambiarCobertura()">
                        <option value="empresa" @selected($cobertura === 'empresa')>Una empresa</option>
                        <option value="empresas" @selected($cobertura === 'empresas')>Empresas seleccionadas</option>
                        <option value="grupo" @selected($cobertura === 'grupo')>Todo el grupo</option>
                    </select>
                    <p class="companies-field-help" x-show="cobertura === 'grupo'" x-cloak>Incluye todas las empresas actuales y futuras del grupo.</p>
                </div>
                <div class="companies-field">
                    <label for="puesto-empresa">Empresa base <span x-show="cobertura !== 'empresa'" x-cloak>(opcional)</span></label>
                    <select id="puesto-empresa" name="empresa_id" x-model="empresa" @change="sede = ''; todaEmpresa = false; limpiarCobertura()" :required="cobertura === 'empresa'">
                        <option value="">Sin empresa base</option>
                        @foreach ($empresas as $opcion)
                            <option value="{{ $opcion->id }}" @selected($empresa === (string) $opcion->id)>{{ $opcion->razon_social }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="companies-field">
                    <label for="puesto-sede">Sede base <span>(opcional)</span></label>
                    <select id="puesto-sede" name="sede_id" x-model="sede" :disabled="!empresa" @change="$nextTick(() => cambiarSede())">
                        <option value="">Corporativo</option>
                        <template x-for="opcion in sedesDisponibles" :key="opcion.id"><option :value="opcion.id" x-text="opcion.nombre"></option></template>
                    </select>
                </div>
                <fieldset class="companies-field companies-field--wide position-coverage" x-show="cobertura === 'empresas'" x-cloak>
                    <legend>Empresas que cubre el puesto</legend>
                    @foreach ($empresas as $opcion)
                        <label class="assignment-company-choice">
                            <input type="checkbox" name="empresas_cobertura[]" value="{{ $opcion->id }}" x-model="empresasSeleccionadas"
                                :disabled="cobertura !== 'empresas'" @change="$nextTick(() => limpiarCobertura())">
                            {{ $opcion->razon_social }}
                        </label>
                    @endforeach
                </fieldset>
                <fieldset class="companies-field companies-field--wide position-coverage" x-show="cobertura !== 'grupo' && empresasIncluidas.length" x-cloak>
                    <legend>Sedes que cubre el puesto</legend>
                    <label class="assignment-company-choice" x-show="cobertura === 'empresa' && sede">
                        <input type="checkbox" name="toda_empresa" value="1" x-model="todaEmpresa"
                            :disabled="cobertura !== 'empresa' || !sede" @change="nombres = []">
                        Cubrir todas las sedes de la empresa
                    </label>
                    <p class="companies-field-help" x-show="cobertura === 'empresas' || !sede">Si dejas una empresa sin sedes marcadas, el puesto cubre toda esa empresa.</p>
                    @foreach ($empresas as $opcion)
                        <div class="position-coverage-sites" x-show="!cubrirTodaEmpresa && empresasIncluidas.includes(@js((string) $opcion->id))">
                            <strong>{{ $opcion->razon_social }}</strong>
                            @forelse ($sedes->where('empresa_id', $opcion->id) as $sedeOpcion)
                                <label class="assignment-company-choice">
                                    <input type="checkbox" name="sedes_cobertura[]" value="{{ $sedeOpcion->id }}" x-model="sedesSeleccionadas"
                                        :disabled="cubrirTodaEmpresa || !empresasIncluidas.includes(@js((string) $opcion->id)) || (cobertura === 'empresa' && sede === @js((string) $sedeOpcion->id))" @change="nombres = []">
                                    {{ $sedeOpcion->nombre }}
                                </label>
                            @empty
                                <p class="companies-field-help">Esta empresa aún no tiene sedes registradas.</p>
                            @endforelse
                        </div>
                    @endforeach
                </fieldset>
                <div class="companies-field">
                    <label for="puesto-cargo">Cargo</label>
                    <select id="puesto-cargo" name="cargo_id" x-model="cargo" required>
                        <option value="">Selecciona un cargo</option>
                        <template x-for="opcion in cargosDisponibles" :key="opcion.id"><option :value="opcion.id" x-text="opcion.nombre"></option></template>
                    </select>
                    <p class="companies-field-help" x-show="sede && !cargosDisponibles.length" x-cloak>Habilita en la sede base un área con cargos activos para ver opciones.</p>
                </div>
                <div class="companies-field">
                    <label for="puesto-superior">Puesto superior <span>(opcional)</span></label>
                    <select id="puesto-superior" name="puesto_superior_id" x-model="superior">
                        <option value="">Sin superior</option>
                        <template x-for="opcion in superioresDisponibles" :key="opcion.id"><option :value="opcion.id" x-text="opcion.nombre"></option></template>
                    </select>
                    <p class="companies-field-help">El superior debe cubrir las mismas empresas y sedes o tener una cobertura mayor.</p>
                </div>
                <dl class="assignment-derived companies-field--wide">
                    <div><dt>Área</dt><dd x-text="cargoElegido?.area ?? '—'">—</dd></div>
                    <div><dt>Departamento</dt><dd x-text="cargoElegido?.departamento ?? '—'">—</dd></div>
                </dl>
                <div class="companies-field">
                    <label for="puesto-nombre">Nombre del puesto</label>
                    <input id="puesto-nombre" name="nombre" maxlength="150" value="{{ $textoAnterior('nombre', $puesto->nombre) }}" required>
                </div>
                @unless ($editando)
                    <div class="companies-field">
                        <label for="puesto-cantidad">Cantidad de puestos</label>
                        <input id="puesto-cantidad" name="cantidad" type="number" min="1" max="100" value="{{ $textoAnterior('cantidad', 1) }}" x-model.number="cantidad">
                    </div>
                @endunless
                <div class="companies-field">
                    <label for="puesto-estado">Estado</label>
                    <select id="puesto-estado" name="activo" required>
                        <option value="1" @selected($estado === '1')>Activo</option>
                        <option value="0" @selected($estado === '0')>Inactivo</option>
                    </select>
                </div>
                <div class="companies-field companies-field--wide">
                    <label for="puesto-descripcion">Descripción <span>(opcional)</span></label>
                    <textarea id="puesto-descripcion" name="descripcion" rows="3">{{ $textoAnterior('descripcion', $puesto->descripcion) }}</textarea>
                </div>
            </div>

            @unless ($editando)
                <input type="hidden" name="nombres_confirmados" :value="JSON.stringify(nombres)">
                <section class="position-preview" x-cloak x-show="nombres.length" aria-label="Vista previa de puestos">
                    <h2>Plazas que se crearán</h2>
                    <ul><template x-for="nombre in nombres" :key="nombre"><li x-text="nombre"></li></template></ul>
                </section>
                <p class="assignment-errors" x-show="error" x-text="error" role="alert"></p>
            @endunless
            <div class="companies-form-actions">
                <a class="companies-control" href="{{ $editando ? route('organizacion.puestos.show', $puesto) : route('organizacion.puestos.index') }}">Cancelar</a>
                @unless ($editando)
                    <button type="button" class="companies-control" x-cloak x-show="cantidad > 1"
                        @click="vistaPrevia($el.form, @js(route('organizacion.puestos.preview')))" :disabled="consultando">Vista previa</button>
                @endunless
                <button type="submit" class="companies-primary" :disabled="cantidad > 1 && !nombres.length">{{ $editando ? 'Guardar cambios' : 'Crear puestos' }}</button>
            </div>
        </form>
    </section>
</x-app-layout>
