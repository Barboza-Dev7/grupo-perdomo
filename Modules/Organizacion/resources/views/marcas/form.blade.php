@php
    $editing = $marca->exists;
    $title = $editing ? 'Editar marca' : 'Nueva marca';
    $action = $editing ? route('organizacion.marcas.update', $marca) : route('organizacion.marcas.store');
@endphp

<x-app-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    <section class="organization-overview" aria-labelledby="brand-form-title">
        <header class="organization-heading">
            <h1 id="brand-form-title">{{ $title }}</h1>
            <p>{{ $editing ? $marca->nombre : 'Registra los datos de una marca.' }}</p>
        </header>

        <form class="companies-card companies-form" method="POST" action="{{ $action }}" enctype="multipart/form-data" data-panel-draft>
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif

            <div class="companies-form-fields">
                <div class="companies-field">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" maxlength="100" value="{{ old('nombre', $marca->nombre) }}" required
                        @error('nombre') aria-invalid="true" aria-describedby="marca-nombre-error" @enderror>
                    @error('nombre')
                        <p id="marca-nombre-error" class="companies-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="companies-field">
                    <label for="activo">Estado</label>
                    <select id="activo" name="activo" required
                        @error('activo') aria-invalid="true" aria-describedby="marca-activo-error" @enderror>
                        <option value="1" @selected((string) old('activo', $marca->activo ? '1' : '0') === '1')>Activa</option>
                        <option value="0" @selected((string) old('activo', $marca->activo ? '1' : '0') === '0')>Inactiva</option>
                    </select>
                    @error('activo')
                        <p id="marca-activo-error" class="companies-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="companies-field companies-field--wide">
                    <label for="descripcion">Descripción <span>(opcional)</span></label>
                    <textarea id="descripcion" name="descripcion" rows="4"
                        @error('descripcion') aria-invalid="true" aria-describedby="marca-descripcion-error" @enderror>{{ old('descripcion', $marca->descripcion) }}</textarea>
                    @error('descripcion')
                        <p id="marca-descripcion-error" class="companies-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                @include('organizacion::logo-field', ['record' => $marca, 'logoRoute' => 'organizacion.marcas.logo', 'fallback' => 'tag'])
            </div>

            <div class="companies-form-actions">
                <a class="companies-control" href="{{ route('organizacion.marcas.index') }}">Cancelar</a>
                <button class="companies-primary" type="submit">{{ $editing ? 'Guardar cambios' : 'Crear marca' }}</button>
            </div>
        </form>
    </section>
</x-app-layout>
