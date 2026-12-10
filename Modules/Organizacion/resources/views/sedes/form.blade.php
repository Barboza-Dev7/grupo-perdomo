@php
    $editing = $sede->exists;
    $title = $editing ? 'Editar sede' : 'Nueva sede';
    $action = $editing ? route('organizacion.sedes.update', $sede) : route('organizacion.sedes.store');
    $empresaSeleccionada = old('empresa_id', $sede->empresa_id);
    $empresaSeleccionada = is_scalar($empresaSeleccionada) ? (string) $empresaSeleccionada : '';
    $estado = old('activo', $sede->activo ? '1' : '0');
    $estado = is_scalar($estado) ? (string) $estado : '';
    $fields = [
        ['nombre', 'Nombre de la sede', 150, 'text', true],
        ['departamento', 'Departamento', 100, 'text', true],
        ['ciudad', 'Ciudad', 100, 'text', true],
        ['direccion', 'Dirección', 255, 'text', true],
        ['telefono', 'Teléfono', 20, 'tel', false],
    ];
@endphp

<x-app-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    <section class="organization-overview" aria-labelledby="site-form-title">
        <header class="organization-heading">
            <h1 id="site-form-title">{{ $title }}</h1>
            <p>{{ $editing ? $sede->nombre : 'Registra una ubicación y asígnala a una empresa.' }}</p>
        </header>

        @if ($empresas->isEmpty())
            <div class="companies-card companies-form">
                <p>Para registrar una sede, primero crea la empresa a la que pertenece.</p>
                <div class="companies-form-actions">
                    <a class="companies-control" href="{{ route('organizacion.sedes.index') }}">Volver</a>
                    @can('create', \Modules\Organizacion\Models\Empresa::class)
                        <a class="companies-primary" href="{{ route('organizacion.empresas.create') }}">Nueva empresa</a>
                    @endcan
                </div>
            </div>
        @else
            <form class="companies-card companies-form" method="POST" action="{{ $action }}" enctype="multipart/form-data" data-panel-draft>
                @csrf
                @if ($editing)
                    @method('PATCH')
                @endif

                <div class="companies-form-fields">
                    <div class="companies-field">
                        <label for="empresa_id">Empresa</label>
                        <select id="empresa_id" name="empresa_id" required
                            @error('empresa_id') aria-invalid="true" aria-describedby="sede-empresa-error" @enderror>
                            <option value="">Selecciona una empresa</option>
                            @foreach ($empresas as $empresa)
                                <option value="{{ $empresa->id }}" @selected($empresaSeleccionada === (string) $empresa->id)>
                                    {{ $empresa->razon_social }}
                                </option>
                            @endforeach
                        </select>
                        @error('empresa_id')
                            <p id="sede-empresa-error" class="companies-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    @foreach ($fields as [$field, $label, $length, $type, $required])
                        @php($value = old($field, $sede->{$field}))
                        <div @class(['companies-field', 'companies-field--wide' => $field === 'direccion'])>
                            <label for="{{ $field }}">{{ $label }} @unless ($required)<span>(opcional)</span>@endunless</label>
                            <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" maxlength="{{ $length }}"
                                value="{{ is_scalar($value) ? $value : '' }}" @required($required)
                                @error($field) aria-invalid="true" aria-describedby="sede-{{ $field }}-error" @enderror>
                            @error($field)
                                <p id="sede-{{ $field }}-error" class="companies-field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach

                    <div class="companies-field">
                        <label for="activo">Estado</label>
                        <select id="activo" name="activo" required
                            @error('activo') aria-invalid="true" aria-describedby="sede-activo-error" @enderror>
                            <option value="1" @selected($estado === '1')>Activa</option>
                            <option value="0" @selected($estado === '0')>Inactiva</option>
                        </select>
                        @error('activo')
                            <p id="sede-activo-error" class="companies-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <section class="site-photo-upload" id="sede-foto" aria-labelledby="site-photo-upload-title">
                    <h2 id="site-photo-upload-title">Foto de la sede</h2>

                    @if ($sede->foto)
                        @include('organizacion::sedes.foto')
                    @endif

                    <div class="companies-field">
                        <label for="foto">{{ $sede->foto ? 'Reemplazar foto' : 'Añadir foto' }} <span>(opcional)</span></label>
                        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
                            aria-describedby="foto-ayuda{{ $errors->has('foto') ? ' foto-error' : '' }}"
                            @error('foto') aria-invalid="true" @enderror>
                        <p id="foto-ayuda" class="companies-field-help">Formato 16:9, por ejemplo 1600 × 900. JPG, PNG o WebP de hasta 2 MB.</p>
                        @error('foto')
                            <p id="foto-error" class="companies-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                <div class="companies-form-actions">
                    <a class="companies-control" href="{{ route('organizacion.sedes.index') }}">Cancelar</a>
                    <button class="companies-primary" type="submit">{{ $editing ? 'Guardar cambios' : 'Crear sede' }}</button>
                </div>
            </form>
        @endif
    </section>
</x-app-layout>
