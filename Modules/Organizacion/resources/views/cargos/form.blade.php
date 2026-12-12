@php
    $editing = $cargo->exists;
    $title = $editing ? 'Editar cargo' : 'Nuevo cargo';
    $action = $editing ? route('organizacion.cargos.update', $cargo) : route('organizacion.cargos.store');
    $listUrl = route('organizacion.cargos.index');
    $nombre = old('nombre', $cargo->nombre);
    $descripcion = old('descripcion', $cargo->descripcion);
    $areaSeleccionada = old('area_id', $cargo->area_id);
    $areaSeleccionada = is_scalar($areaSeleccionada) ? (string) $areaSeleccionada : '';
    $departamentoSeleccionado = old('departamento_id', $cargo->departamento_id);
    $departamentoSeleccionado = is_scalar($departamentoSeleccionado) ? (string) $departamentoSeleccionado : '';
    $estado = old('activo', $cargo->activo ? '1' : '0');
@endphp

<x-app-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    <section class="organization-overview" aria-labelledby="cargo-form-title">
        <header class="organization-heading">
            <h1 id="cargo-form-title">{{ $title }}</h1>
            <p>{{ $editing ? $cargo->nombre : 'Registra un puesto de trabajo y vincúlalo con su área.' }}</p>
        </header>

        @if ($areas->isEmpty())
            <div class="companies-card companies-form">
                <p>Para registrar un cargo, primero crea el área a la que pertenece.</p>
                <div class="companies-form-actions">
                    <a class="companies-control" href="{{ $listUrl }}">Volver</a>
                    @can('create', \Modules\Organizacion\Models\Area::class)
                        <a class="companies-primary" href="{{ route('organizacion.areas.create') }}">Nueva área</a>
                    @endcan
                </div>
            </div>
        @else
            <form class="companies-card companies-form" method="POST" action="{{ $action }}" data-panel-draft
                x-data="{ area: @js($areaSeleccionada), departamento: @js($departamentoSeleccionado) }">
                @csrf
                @if ($editing)
                    @method('PATCH')
                @endif

                <div class="companies-form-fields">
                    <div class="companies-field">
                        <label for="nombre">Nombre del cargo</label>
                        <input id="nombre" name="nombre" type="text" maxlength="100" required
                            value="{{ is_scalar($nombre) ? $nombre : '' }}"
                            @error('nombre') aria-invalid="true" aria-describedby="cargo-nombre-error" @enderror>
                        @error('nombre')
                            <p id="cargo-nombre-error" class="companies-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="companies-field">
                        <label for="area_id">Área</label>
                        <select id="area_id" name="area_id" required x-model="area" @change="departamento = ''"
                            @error('area_id') aria-invalid="true" aria-describedby="cargo-area-error" @enderror>
                            <option value="">Selecciona un área</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}" @selected($areaSeleccionada === (string) $area->id)>
                                    {{ $area->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('area_id')
                            <p id="cargo-area-error" class="companies-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="companies-field">
                        <label for="departamento_id">Departamento <span>(opcional)</span></label>
                        <select id="departamento_id" name="departamento_id" x-model="departamento" :disabled="!area"
                            aria-describedby="cargo-departamento-ayuda{{ $errors->has('departamento_id') ? ' cargo-departamento-error' : '' }}"
                            @error('departamento_id') aria-invalid="true" @enderror>
                            <option value="">Sin departamento</option>
                            @foreach ($areas as $area)
                                @foreach ($area->departamentos as $departamento)
                                    <option value="{{ $departamento->id }}" @selected($departamentoSeleccionado === (string) $departamento->id)
                                        :hidden="area !== '{{ $area->id }}'" :disabled="area !== '{{ $area->id }}'">
                                        {{ $departamento->nombre }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                        <p id="cargo-departamento-ayuda" class="companies-field-help">Selecciona un área para ver sus departamentos.</p>
                        @error('departamento_id')
                            <p id="cargo-departamento-error" class="companies-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="companies-field">
                        <label for="activo">Estado</label>
                        <select id="activo" name="activo" required
                            @error('activo') aria-invalid="true" aria-describedby="cargo-activo-error" @enderror>
                            <option value="1" @selected(is_scalar($estado) && (string) $estado === '1')>Activo</option>
                            <option value="0" @selected(is_scalar($estado) && (string) $estado === '0')>Inactivo</option>
                        </select>
                        @error('activo')
                            <p id="cargo-activo-error" class="companies-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="companies-field companies-field--wide">
                        <label for="descripcion">Descripción <span>(opcional)</span></label>
                        <textarea id="descripcion" name="descripcion" rows="4"
                            @error('descripcion') aria-invalid="true" aria-describedby="cargo-descripcion-error" @enderror>{{ is_scalar($descripcion) ? $descripcion : '' }}</textarea>
                        @error('descripcion')
                            <p id="cargo-descripcion-error" class="companies-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="companies-form-actions">
                    <a class="companies-control" href="{{ $listUrl }}">Cancelar</a>
                    <button class="companies-primary" type="submit">{{ $editing ? 'Guardar cambios' : 'Crear cargo' }}</button>
                </div>
            </form>
            @if ($editing && auth()->user()->can('access.roles.view'))
                <div class="user-admin-card"><h2>Roles predeterminados</h2>
                <p>{{ $cargo->rolesPredeterminados->map(fn ($rol) => $rol->nombre ?? $rol->name)->join(', ') ?: 'Sin roles predeterminados' }}</p>
                <a class="companies-control" href="{{ route('control-acceso.roles.index') }}">Consultar roles</a></div>
            @endif
        @endif
    </section>
</x-app-layout>
