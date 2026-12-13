@php
    $editando = $edicion->exists;
    $titulo = $editando ? 'Gestionar vigencia' : ($origen ? 'Trasladar o ascender' : 'Nueva asignación laboral');
    $historial = route('organizacion.empleados.asignaciones.index', $empleado);
    $accion = $editando
        ? route('organizacion.empleados.asignaciones.update', [$empleado, $edicion])
        : route('organizacion.empleados.asignaciones.store', $empleado);
    $fragmento = request()->header('HX-Target') === 'asignacion-panel';
    $inicio = old('fecha_inicio', $edicion->fecha_inicio->toDateString());
    $fin = old('fecha_fin', $edicion->fecha_fin?->toDateString());
    $temporal = (bool) old('temporal', $edicion->temporal);
    $hoyOperativo = \Modules\Organizacion\Support\FechaOperativa::hoy()->toDateString();
    $principal = old('principal', $editando || $origen ? (string) (int) $edicion->principal : '');
    $principal = is_scalar($principal) ? (string) $principal : '';
    $tipoOriginal = $editando && $edicion->fecha_inicio->toDateString() < $hoyOperativo
        ? ['principal' => (string) (int) $edicion->principal, 'temporal' => $edicion->temporal] : null;
    $puestoInicial = old('puesto_id', $edicion->puesto_id);
    $puestoInicial = is_scalar($puestoInicial) ? (string) $puestoInicial : '';
    $catalogo = $puestos->map(function ($puesto) use ($resolverFormulario, $empleado, $cobertura, $ubicaciones) {
        $supervision = $resolverFormulario->resolver($puesto, $empleado->id);
        $alcance = $cobertura->ubicaciones($puesto, $ubicaciones);
        return [
            'empresas' => collect($alcance['empresas'])->map(fn ($id) => ['id' => $id, 'nombre' => $ubicaciones['empresas'][$id]])->all(),
            'sedes' => collect($alcance['sedes'])->map(fn ($id) => ['id' => $id, 'nombre' => $ubicaciones['sedes'][$id]->nombre,
                'empresa' => (string) $ubicaciones['sedes'][$id]->empresa_id])->all(),
            'id' => (string) $puesto->id, 'nombre' => $puesto->nombre,
            'empresa' => (string) $puesto->empresa_id, 'empresaNombre' => $puesto->etiquetaCobertura(),
            'sede' => (string) $puesto->sede_id, 'sedeNombre' => $puesto->sede?->nombre ?? 'Corporativo',
            'cargo' => (string) $puesto->cargo_id, 'cargoNombre' => $puesto->cargo->nombre,
            'area' => $puesto->cargo->area->nombre, 'departamento' => $puesto->cargo->departamento?->nombre,
            'superior' => $supervision['superior']?->nombre,
            'supervisor' => $supervision['empleado']?->nombreCompleto(),
            'provisional' => $supervision['provisional'],
            'periodos' => $puesto->asignaciones->map(fn ($ocupacion) => [
                'inicio' => $ocupacion->fecha_inicio->toDateString(), 'fin' => $ocupacion->fecha_fin?->toDateString(),
            ])->all(),
        ];
    });
@endphp

<dialog class="assignment-drawer" aria-labelledby="assignment-drawer-title"
    x-data="formularioOcupacion" x-init="$el.showModal()"
    data-puestos="{{ \Illuminate\Support\Js::encode($catalogo) }}"
    data-inicial="{{ \Illuminate\Support\Js::encode(['puesto' => $puestoInicial, 'inicio' => is_scalar($inicio) ? (string) $inicio : '', 'fin' => is_scalar($fin) ? (string) $fin : '', 'principal' => $principal, 'temporal' => $temporal, 'tipoOriginal' => $tipoOriginal, 'origen' => (string) $origen?->puesto_id]) }}"
    @if (! $fragmento) @close="window.location.assign(@js($historial))" @endif>
    <header class="assignment-drawer-heading">
        <h2 id="assignment-drawer-title">{{ $titulo }}</h2>
        <button type="button" class="companies-control" aria-label="Cerrar formulario" @click="$el.closest('dialog').close()"><x-panel-icon name="close" /></button>
    </header>

    <form class="assignment-drawer-form companies-form" method="POST" action="{{ $accion }}" data-panel-draft>
        @csrf
        @if ($editando)
            @method('PATCH')
        @endif
        @if ($origen)
            <input type="hidden" name="traslado_desde" value="{{ $origen->id }}">
            <p class="position-detail-note">El puesto «{{ $origen->puesto->nombre }}» se libera el día en que empieza el nuevo.</p>
        @endif
        @if ($errors->any())
            <ul class="assignment-errors" role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif

        <div class="companies-form-fields">
            <div class="companies-field companies-field--wide">
                <label for="asignacion-empleado">Empleado</label>
                <input id="asignacion-empleado" value="{{ $empleado->nombreCompleto() }}" readonly>
            </div>

            @if ($editando)
                <dl class="assignment-derived companies-field--wide">
                    <div><dt>Puesto</dt><dd>{{ $edicion->puesto->nombre }}</dd></div>
                    <div><dt>Empresa y sede</dt><dd>{{ $edicion->puesto->etiquetaCobertura() }} · {{ $edicion->puesto->sede?->nombre ?? 'Corporativo' }}</dd></div>
                    <div><dt>Fecha de inicio</dt><dd>{{ $edicion->fecha_inicio->format('d/m/Y') }}</dd></div>
                </dl>
            @else
                <div class="companies-field">
                    <label for="asignacion-inicio">Fecha de inicio</label>
                    <input id="asignacion-inicio" name="fecha_inicio" type="date" x-model="inicio" @change="validarPuesto()" required>
                </div>
            @endif
            <div class="companies-field">
                <label for="asignacion-fin">Fecha de finalización <span>(último día)</span></label>
                <input id="asignacion-fin" name="fecha_fin" type="date" x-model="fin" @change="validarPuesto()" :min="inicio" :required="temporal">
            </div>

            @unless ($editando)
                @foreach (['empresa' => 'Empresa', 'sede' => 'Sede', 'cargo' => 'Cargo'] as $campo => $etiqueta)
                    <div class="companies-field">
                        <label for="asignacion-{{ $campo }}">{{ $etiqueta }}</label>
                        <select id="asignacion-{{ $campo }}" x-model="{{ $campo }}" @change="validarPuesto()">
                            <option value="">Todos</option>
                            <template x-for="opcion in opciones('{{ $campo }}')" :key="opcion.id">
                                <option :value="opcion.id" x-text="opcion.nombre"></option>
                            </template>
                        </select>
                    </div>
                @endforeach
                <div class="companies-field companies-field--wide">
                    <label for="asignacion-puesto">Puesto disponible</label>
                    <select id="asignacion-puesto" name="puesto_id" x-model="puesto" required>
                        <option value="">Selecciona un puesto</option>
                        <template x-for="opcion in disponibles" :key="opcion.id">
                            <option :value="opcion.id" x-text="opcion.nombre + ' · ' + opcion.empresaNombre + ' · ' + opcion.sedeNombre"></option>
                        </template>
                    </select>
                    <p class="companies-field-help" x-show="!disponibles.length">No hay puestos disponibles para ese periodo y filtros.</p>
                </div>
                <dl class="assignment-derived companies-field--wide" x-show="elegido" x-cloak>
                    <div><dt>Empresa</dt><dd x-text="elegido?.empresaNombre"></dd></div>
                    <div><dt>Sede</dt><dd x-text="elegido?.sedeNombre"></dd></div>
                    <div><dt>Cargo</dt><dd x-text="elegido?.cargoNombre"></dd></div>
                    <div><dt>Área</dt><dd x-text="elegido?.area"></dd></div>
                    <div><dt>Departamento</dt><dd x-text="elegido?.departamento ?? '—'"></dd></div>
                    <div><dt>Puesto superior</dt><dd x-text="elegido?.superior ?? 'Sin superior'"></dd></div>
                    <div class="companies-field--wide"><dt>Supervisor efectivo actual</dt><dd x-text="elegido?.supervisor ? elegido.supervisor + (elegido.provisional ? ' (provisional)' : '') : 'Sin supervisor disponible'"></dd></div>
                </dl>
            @endunless

            <div class="assignment-type-options companies-field--wide" role="group" aria-label="Clase de asignación">
                <label class="assignment-company-choice">
                    <input type="radio" name="principal" value="1" x-model="principal" @checked($principal === '1') required> Principal
                </label>
                <label class="assignment-company-choice">
                    <input type="radio" name="principal" value="0" x-model="principal" @checked($principal === '0') required> Secundaria
                </label>
                <label class="assignment-company-choice">
                    <input type="hidden" name="temporal" value="0">
                    <input type="checkbox" name="temporal" value="1" x-model="temporal" @checked($temporal)> Temporal
                </label>
                <p class="companies-field-help">Elige Principal o Secundaria. Marca Temporal si la asignación tiene un fin previsto.</p>
            </div>

            @if ($tipoOriginal)
                <div class="companies-field companies-field--wide" x-show="cambiaTipo" x-cloak>
                    <label for="asignacion-fecha-cambio">Fecha efectiva del cambio</label>
                    <input id="asignacion-fecha-cambio" name="fecha_cambio" type="date" value="{{ old('fecha_cambio', $hoyOperativo) }}"
                        min="{{ $hoyOperativo }}" max="{{ $edicion->fecha_fin?->toDateString() ?? '9999-12-31' }}"
                        :required="cambiaTipo" :disabled="!cambiaTipo">
                    <p class="companies-field-help">El tipo anterior se conserva hasta el día anterior a esta fecha.</p>
                </div>
            @endif

            @if ($editando)
                <div class="companies-field companies-field--wide">
                    <label for="asignacion-estado">Estado</label>
                    <select id="asignacion-estado" name="activo">
                        <option value="1" @selected((string) old('activo', $edicion->activo ? '1' : '0') === '1')>Conservar la asignación</option>
                        @if ($edicion->fecha_inicio->toDateString() >= \Modules\Organizacion\Support\FechaOperativa::hoy()->toDateString())
                            <option value="0" @selected((string) old('activo') === '0')>Anular asignación programada</option>
                        @endif
                    </select>
                    <p class="companies-field-help">Para finalizar una ocupación que ya comenzó, indica su último día.</p>
                </div>
            @endif
        </div>

        <footer class="companies-form-actions">
            @if ($fragmento)
                <button class="companies-control" type="button" @click="$el.closest('dialog').close()">Cancelar</button>
            @else
                <a class="companies-control" href="{{ $historial }}">Cancelar</a>
            @endif
            <button class="companies-primary" type="submit" @if (! $editando && ! $empleado->activo) disabled @else :disabled="principal === ''" @endif>Guardar asignación</button>
        </footer>
    </form>
</dialog>
