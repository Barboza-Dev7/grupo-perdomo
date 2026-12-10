@php
    $editing = $empresa->exists;
    $title = $editing ? 'Editar empresa' : 'Nueva empresa';
    $action = $editing ? route('organizacion.empresas.update', $empresa) : route('organizacion.empresas.store');
@endphp

<x-app-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    <section class="organization-overview" aria-labelledby="company-form-title">
        <header class="organization-heading">
            <h1 id="company-form-title">{{ $title }}</h1>
            <p>{{ $editing ? $empresa->razon_social : 'Registra los datos de la persona jurídica.' }}</p>
        </header>

        <form class="companies-card companies-form" method="POST" action="{{ $action }}" enctype="multipart/form-data" data-panel-draft>
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif

            <div class="companies-form-fields">
                <div class="companies-field">
                    <label for="razon_social">Razón social</label>
                    <input type="text" id="razon_social" name="razon_social" maxlength="200"
                        value="{{ old('razon_social', $empresa->razon_social) }}" required
                        @error('razon_social') aria-invalid="true" aria-describedby="razon-social-error" @enderror>
                    @error('razon_social')
                        <p id="razon-social-error" class="companies-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="companies-field">
                    <label for="nombre_comercial">Nombre comercial <span>(opcional)</span></label>
                    <input type="text" id="nombre_comercial" name="nombre_comercial" maxlength="150"
                        value="{{ old('nombre_comercial', $empresa->nombre_comercial) }}"
                        @error('nombre_comercial') aria-invalid="true" aria-describedby="nombre-comercial-error" @enderror>
                    @error('nombre_comercial')
                        <p id="nombre-comercial-error" class="companies-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="companies-field">
                    <label for="nit">NIT</label>
                    <input type="text" id="nit" name="nit" inputmode="numeric" maxlength="40"
                        value="{{ old('nit', $empresa->nit) }}" required
                        aria-describedby="nit-help @error('nit') nit-error @enderror"
                        @error('nit') aria-invalid="true" @enderror>
                    <p id="nit-help" class="companies-field-help">Puedes ingresarlo con puntos y guion.</p>
                    @error('nit')
                        <p id="nit-error" class="companies-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div class="companies-field">
                    <label for="activa">Estado</label>
                    <select id="activa" name="activa" required
                        @error('activa') aria-invalid="true" aria-describedby="activa-error" @enderror>
                        <option value="1" @selected((string) old('activa', $empresa->activa ? '1' : '0') === '1')>Activa</option>
                        <option value="0" @selected((string) old('activa', $empresa->activa ? '1' : '0') === '0')>Inactiva</option>
                    </select>
                    @error('activa')
                        <p id="activa-error" class="companies-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                @include('organizacion::logo-field', ['record' => $empresa, 'logoRoute' => 'organizacion.empresas.logo', 'fallback' => 'building'])
            </div>

            <div class="companies-form-actions">
                <a class="companies-control" href="{{ route('organizacion.empresas.index') }}">Cancelar</a>
                <button class="companies-primary" type="submit">{{ $editing ? 'Guardar cambios' : 'Crear empresa' }}</button>
            </div>
        </form>
    </section>
</x-app-layout>
