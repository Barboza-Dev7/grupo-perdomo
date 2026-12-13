@php
    $editing = $registro->exists;
    $title = $area
        ? ($editing ? 'Editar departamento' : 'Nuevo departamento')
        : ($editing ? 'Editar área' : 'Nueva área');

    $action = $area
        ? ($editing ? route('organizacion.areas.departamentos.update', [$area, $registro]) : route('organizacion.areas.departamentos.store', $area))
        : ($editing ? route('organizacion.areas.update', $registro) : route('organizacion.areas.store'));

    $back = route('organizacion.areas.index', ['area' => $area?->id ?? $registro->id]);
    $nombre = old('nombre', $registro->nombre);
    $descripcion = old('descripcion', $registro->descripcion);
    $activo = old('activo', $registro->activo ? '1' : '0');
    $activo = is_scalar($activo) ? (string) $activo : '';
@endphp

<x-app-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    <section class="organization-overview" aria-labelledby="structure-form-title">
        <header class="organization-heading">
            <h1 id="structure-form-title">{{ $title }}</h1>
            @if ($area)
                <p>Área: {{ $area->nombre }}</p>
            @else
                <p>Define una división funcional del grupo empresarial.</p>
            @endif
        </header>

        <form class="companies-card companies-form" method="POST" action="{{ $action }}" data-panel-draft>
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif

            <div class="companies-form-fields">
                <div class="companies-field">
                    <label for="nombre">Nombre</label>
                    <input id="nombre" name="nombre" type="text" maxlength="100"
                        value="{{ is_scalar($nombre) ? $nombre : '' }}" required
                        @error('nombre') aria-invalid="true" aria-describedby="estructura-nombre-error" @enderror>
                    @error('nombre')
                        <p class="companies-field-error" id="estructura-nombre-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="companies-field">
                    <label for="activo">Estado</label>
                    <select id="activo" name="activo" required
                        @error('activo') aria-invalid="true" aria-describedby="estructura-activo-error" @enderror>
                        <option value="1" @selected($activo === '1')>{{ $area ? 'Activo' : 'Activa' }}</option>
                        <option value="0" @selected($activo === '0')>{{ $area ? 'Inactivo' : 'Inactiva' }}</option>
                    </select>
                    @error('activo')
                        <p class="companies-field-error" id="estructura-activo-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="companies-field companies-field--wide">
                    <label for="descripcion">Descripción <span>(opcional)</span></label>
                    <textarea id="descripcion" name="descripcion" rows="4"
                        @error('descripcion') aria-invalid="true" aria-describedby="estructura-descripcion-error" @enderror>{{ is_scalar($descripcion) ? $descripcion : '' }}</textarea>
                    @error('descripcion')
                        <p class="companies-field-error" id="estructura-descripcion-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="companies-form-actions">
                <a class="companies-control" href="{{ $back }}">Cancelar</a>
                <button class="companies-primary" type="submit">
                    {{ $editing ? 'Guardar cambios' : ($area ? 'Crear departamento' : 'Crear área') }}
                </button>
            </div>
        </form>
    </section>
</x-app-layout>
