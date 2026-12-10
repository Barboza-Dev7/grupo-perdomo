@php
    $editando = $edicion->exists;
    $puedeGuardar = $editando || $empleado->activo;
    $titulo = $editando ? 'Editar asignación laboral' : 'Nueva asignación laboral';
    $historial = route('organizacion.empleados.asignaciones.index', $empleado);
    $accion = $editando
        ? route('organizacion.empleados.asignaciones.update', [$empleado, $edicion])
        : route('organizacion.empleados.asignaciones.store', $empleado);
    $valores = [
        'empresa' => old('empresa_id', $edicion->empresa_id),
        'sede' => old('sede_id', $edicion->sede_id),
        'cargo' => old('cargo_id', $edicion->cargo_id),
        'supervisor' => old('supervisor_asignacion_id', $edicion->supervisor_asignacion_id),
        'inicio' => old('fecha_inicio', $edicion->fecha_inicio->toDateString()),
    ];
    $valores = array_map(fn ($valor) => is_scalar($valor) ? (string) $valor : '', $valores);
    $finalizacion = old('fecha_fin', $edicion->fecha_fin?->toDateString());
    $estado = old('activo', $edicion->activo ? '1' : '0');
    $datosCargos = $cargos->mapWithKeys(fn ($cargo) => [$cargo->id => [
        'area' => $cargo->area->nombre,
        'departamento' => $cargo->departamento?->nombre,
    ]]);
    $varias = ! $editando && in_array(old('varias_empresas'), [true, 1, '1'], true);
    $empresasSeleccionadas = old('empresa_ids', []);
    $empresasSeleccionadas = is_array($empresasSeleccionadas)
        ? array_values(array_map('strval', array_filter($empresasSeleccionadas, 'is_scalar')))
        : [];
    $supervisoresElegidos = old('supervisores_empresa', []);
    $supervisoresElegidos = $empresas->mapWithKeys(function ($empresa) use ($supervisoresElegidos) {
        $supervisor = is_array($supervisoresElegidos) ? ($supervisoresElegidos[$empresa->id] ?? null) : null;

        return [$empresa->id => is_scalar($supervisor) ? (string) $supervisor : ''];
    });
    $supervisoresPorEmpresa = $editando ? [] : $supervisores->groupBy('empresa_id')->map(fn ($grupo) => $grupo
        ->map(fn ($supervisor) => [
            'id' => (string) $supervisor->id,
            'nombre' => $supervisor->empleado->nombres.' '.$supervisor->empleado->apellidos.' · '.$supervisor->cargo->nombre
                .' · '.($supervisor->sede?->nombre ?? 'Corporativo'),
            'inicio' => $supervisor->fecha_inicio->toDateString(),
            'fin' => $supervisor->fecha_fin?->toDateString(),
        ])->values());
    $sedesPorEmpresa = $sedes->groupBy('empresa_id')->map(fn ($sedesEmpresa) => $sedesEmpresa
        ->map(fn ($sede) => ['id' => (string) $sede->id, 'nombre' => $sede->nombre])->values());
    $fragmento = request()->header('HX-Target') === 'asignacion-panel';
@endphp

<dialog class="assignment-drawer" aria-labelledby="assignment-drawer-title"
    x-data="{
        ...@js($valores),
        varias: @js($varias),
        cargos: @js($datosCargos),
        sedesPorEmpresa: @js($sedesPorEmpresa),
        empresasElegidas: @js($empresasSeleccionadas),
        supervisoresElegidos: @js($supervisoresElegidos),
        supervisoresPorEmpresa: @js($supervisoresPorEmpresa),
        get sedesDisponibles() { return this.sedesPorEmpresa[this.empresa] ?? []; },
        supervisoresDisponibles(empresaId, fecha = this.inicio) {
            return (this.supervisoresPorEmpresa[empresaId] ?? [])
                .filter(opcion => fecha >= opcion.inicio && (!opcion.fin || fecha <= opcion.fin));
        },
        actualizarSupervisores(fecha) {
            this.supervisor = '';
            this.supervisoresElegidos = Object.fromEntries(Object.entries(this.supervisoresElegidos)
                .map(([empresaId, supervisorId]) => [
                    empresaId,
                    this.supervisoresDisponibles(empresaId, fecha).some(opcion => opcion.id === supervisorId) ? supervisorId : ''
                ]));
        }
    }"
    x-init="$el.showModal()" @if (! $fragmento) @close="window.location.assign(@js($historial))" @endif>
    <header class="assignment-drawer-heading">
        <h2 id="assignment-drawer-title">{{ $titulo }}</h2>
        <button type="button" class="companies-control" aria-label="Cerrar formulario"
            @click="$el.closest('dialog').close()"><x-panel-icon name="close" /></button>
    </header>

    <form class="assignment-drawer-form companies-form" method="POST" action="{{ $accion }}" data-panel-draft>
        @csrf
        @if ($editando)
            @method('PATCH')
        @endif

        @if ($errors->any())
            <div class="assignment-errors" role="alert">
                <strong>Revisa los datos de la asignación.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @unless ($puedeGuardar)
            <p class="assignment-muted">El empleado debe estar activo para registrar una asignación.</p>
        @endunless

        <div class="companies-form-fields">
            <div class="companies-field companies-field--wide">
                <label for="asignacion-empleado">Empleado</label>
                <input id="asignacion-empleado" value="{{ $empleado->nombres }} {{ $empleado->apellidos }}" readonly>
            </div>

            @unless ($editando)
                <label class="assignment-company-choice companies-field--wide">
                    <input id="asignacion-varias-empresas" name="varias_empresas" type="checkbox" value="1"
                        x-model="varias" @checked($varias)>
                    <span>Asignar el cargo en varias empresas</span>
                </label>

                <fieldset class="assignment-company-list companies-field--wide" x-show="varias" :disabled="!varias"
                    @if (! $varias) x-cloak @endif aria-describedby="asignacion-empresas-ayuda">
                    <legend>Empresas</legend>
                    <p id="asignacion-empresas-ayuda" class="companies-field-help">
                        Se creará una asignación corporativa por empresa. Puedes elegir un supervisor directo para cada una.
                    </p>
                    @forelse ($empresas as $empresa)
                        <div>
                            <label class="assignment-company-choice">
                                <input type="checkbox" name="empresa_ids[]" value="{{ $empresa->id }}" x-model="empresasElegidas"
                                    @checked(in_array((string) $empresa->id, $empresasSeleccionadas, true))>
                                <span>{{ $empresa->razon_social }}</span>
                            </label>
                            <div class="companies-field assignment-company-supervisor"
                                x-show="empresasElegidas.includes('{{ $empresa->id }}')"
                                @unless (in_array((string) $empresa->id, $empresasSeleccionadas, true)) x-cloak @endunless>
                                <label for="asignacion-supervisor-{{ $empresa->id }}">
                                    Supervisor directo en {{ $empresa->razon_social }} <span>(opcional)</span>
                                </label>
                                <select id="asignacion-supervisor-{{ $empresa->id }}" name="supervisores_empresa[{{ $empresa->id }}]"
                                    x-model="supervisoresElegidos['{{ $empresa->id }}']"
                                    :disabled="!empresasElegidas.includes('{{ $empresa->id }}')">
                                    <option value="">Sin supervisor</option>
                                    <template x-for="opcion in supervisoresDisponibles('{{ $empresa->id }}')" :key="opcion.id">
                                        <option :value="opcion.id" x-text="opcion.nombre"></option>
                                    </template>
                                </select>
                                <p class="companies-field-help" x-show="!supervisoresDisponibles('{{ $empresa->id }}').length">
                                    No hay supervisores disponibles para esta fecha.
                                </p>
                            </div>
                        </div>
                    @empty
                        <p class="assignment-muted">No hay empresas activas disponibles.</p>
                    @endforelse
                </fieldset>
            @endunless

            <div class="companies-field companies-field--wide" x-show="!varias" @if ($varias) x-cloak @endif>
                <label for="asignacion-empresa">Empresa</label>
                <select id="asignacion-empresa" name="empresa_id" x-model="empresa" @change="sede = ''; supervisor = ''"
                    :disabled="varias" required>
                    <option value="">Selecciona una empresa</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}" @selected($valores['empresa'] === (string) $empresa->id)>{{ $empresa->razon_social }}</option>
                    @endforeach
                </select>
            </div>

            <div class="companies-field companies-field--wide" x-show="!varias" @if ($varias) x-cloak @endif>
                <label for="asignacion-sede">Sede <span>(opcional)</span></label>
                <select id="asignacion-sede" name="sede_id" x-model="sede" :disabled="varias || !empresa"
                    aria-describedby="asignacion-sede-ayuda">
                    <option value="">Corporativo (sin sede)</option>
                    <template x-for="opcion in sedesDisponibles" :key="opcion.id">
                        <option :value="opcion.id" x-text="opcion.nombre"></option>
                    </template>
                </select>
                <p id="asignacion-sede-ayuda" class="companies-field-help" aria-live="polite"
                    x-text="!empresa ? 'Selecciona primero una empresa.' : (sedesDisponibles.length ? '' : 'Esta empresa no tiene sedes activas registradas.')"></p>
            </div>

            <div class="companies-field companies-field--wide">
                <label for="asignacion-cargo">Cargo</label>
                <select id="asignacion-cargo" name="cargo_id" x-model="cargo" required>
                    <option value="">Selecciona un cargo</option>
                    @foreach ($cargos as $cargo)
                        <option value="{{ $cargo->id }}" @selected($valores['cargo'] === (string) $cargo->id)>{{ $cargo->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <dl class="assignment-derived companies-field--wide">
                <div><dt>Área del cargo</dt><dd x-text="cargos[cargo]?.area ?? '—'">{{ $datosCargos->get($valores['cargo'])['area'] ?? '—' }}</dd></div>
                <div><dt>Departamento del cargo</dt><dd x-text="cargos[cargo]?.departamento ?? '—'">{{ $datosCargos->get($valores['cargo'])['departamento'] ?? '—' }}</dd></div>
            </dl>

            <div class="companies-field companies-field--wide" x-show="!varias" @if ($varias) x-cloak @endif>
                <label for="asignacion-supervisor">Supervisor directo <span>(opcional)</span></label>
                <select id="asignacion-supervisor" name="supervisor_asignacion_id" x-model="supervisor" :disabled="varias">
                    <option value="">Sin supervisor</option>
                    @foreach ($supervisores as $supervisor)
                        @php
                            $esActual = $edicion->supervisor_asignacion_id === $supervisor->id;
                            $opcion = $esActual
                                ? "empresa === '{$supervisor->empresa_id}'"
                                : "empresa === '{$supervisor->empresa_id}' && inicio >= '{$supervisor->fecha_inicio->toDateString()}'"
                                    .($supervisor->fecha_fin ? " && inicio <= '{$supervisor->fecha_fin->toDateString()}'" : '');
                        @endphp
                        <option value="{{ $supervisor->id }}" @selected($valores['supervisor'] === (string) $supervisor->id)
                            :hidden="!({{ $opcion }})" :disabled="!({{ $opcion }})">
                            {{ $supervisor->empleado->nombres }} {{ $supervisor->empleado->apellidos }} · {{ $supervisor->cargo->nombre }} · {{ $supervisor->sede?->nombre ?? 'Corporativo' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="companies-field">
                <label for="asignacion-inicio">Fecha de inicio</label>
                <input id="asignacion-inicio" name="fecha_inicio" type="date" value="{{ $valores['inicio'] }}"
                    x-model="inicio" @change="actualizarSupervisores($event.target.value)" required>
            </div>
            <div class="companies-field">
                <label for="asignacion-fin">Fecha de finalización <span>(opcional)</span></label>
                <input id="asignacion-fin" name="fecha_fin" type="date" value="{{ is_scalar($finalizacion) ? $finalizacion : '' }}"
                    :min="inicio" aria-describedby="asignacion-fin-ayuda">
                <p id="asignacion-fin-ayuda" class="companies-field-help">Último día en el cargo. Una renovación puede comenzar al día siguiente.</p>
            </div>
            <div class="companies-field">
                <label for="asignacion-estado">Estado</label>
                <select id="asignacion-estado" name="activo" required>
                    <option value="1" @selected((string) $estado === '1')>Activa</option>
                    <option value="0" @selected($estado === '0' || $estado === 0)>Inactiva</option>
                </select>
            </div>
        </div>

        <footer class="companies-form-actions">
            @if ($fragmento)
                <button class="companies-control" type="button" @click="$el.closest('dialog').close()">Cancelar</button>
            @else
                <a class="companies-control" href="{{ $historial }}">Cancelar</a>
            @endif
            <button class="companies-primary" type="submit" @disabled(! $puedeGuardar)>Guardar asignación</button>
        </footer>
    </form>
</dialog>
