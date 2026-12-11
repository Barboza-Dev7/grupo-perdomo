@php
    $editing = $empleado->exists;
    $title = $editing ? 'Editar empleado' : 'Nuevo empleado';
    $action = $editing ? route('organizacion.empleados.update', $empleado) : route('organizacion.empleados.store');
    $fotoUrl = $empleado->fotoUrl();
    $estado = old('activo', $empleado->activo ? '1' : '0');
    $estado = is_scalar($estado) ? (string) $estado : '';
    $fechaSalida = old('fecha_salida', \Modules\Organizacion\Support\FechaOperativa::hoy()->toDateString());
    $tiposDocumento = $empleado::TIPOS_DOCUMENTO;
    $tipoActual = $empleado->tipo_documento;
    $tipoSeleccionado = old('tipo_documento', $tipoActual ?? $tiposDocumento[0]);
    $fields = [
        ['numero_documento', 'Número de documento', 30, 'text', true],
        ['nombres', 'Nombres', 100, 'text', true],
        ['apellidos', 'Apellidos', 100, 'text', true],
        ['telefono', 'Teléfono', 20, 'tel', false],
        ['correo', 'Correo electrónico', 255, 'email', false],
    ];
@endphp

<x-app-layout>
    <x-slot:title>{{ $title }}</x-slot:title>

    <section class="organization-overview" aria-labelledby="empleado-form-title">
        <header class="organization-heading">
            <h1 id="empleado-form-title">{{ $title }}</h1>
            <p>{{ $editing ? $empleado->nombres.' '.$empleado->apellidos : 'Registra los datos de identificación y contacto del empleado.' }}</p>
        </header>

        <form class="companies-card companies-form" method="POST" action="{{ $action }}" enctype="multipart/form-data" autocomplete="off" data-panel-draft
            x-data="{ estadoEmpleado: @js($estado) }">
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif

            <div class="companies-form-fields">
                <div class="companies-field">
                    <label for="tipo_documento">Tipo de documento</label>
                    <select id="tipo_documento" name="tipo_documento" required
                        @error('tipo_documento') aria-invalid="true" aria-describedby="empleado-tipo-documento-error" @enderror>
                        @if ($tipoActual !== null && ! in_array($tipoActual, $tiposDocumento, true))
                            <option value="{{ $tipoActual }}" @selected($tipoSeleccionado === $tipoActual)>
                                {{ $tipoActual }} (actual)
                            </option>
                        @endif
                        @foreach ($tiposDocumento as $tipo)
                            <option value="{{ $tipo }}" @selected($tipoSeleccionado === $tipo)>{{ $tipo }}</option>
                        @endforeach
                    </select>
                    @error('tipo_documento')
                        <p id="empleado-tipo-documento-error" class="companies-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                @foreach ($fields as [$field, $label, $length, $type, $required])
                    @php($value = old($field, $empleado->{$field}))
                    <div class="companies-field">
                        <label for="{{ $field }}">{{ $label }} @unless ($required)<span>(opcional)</span>@endunless</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" maxlength="{{ $length }}"
                            value="{{ is_scalar($value) ? $value : '' }}" @required($required)
                            @error($field) aria-invalid="true" aria-describedby="empleado-{{ $field }}-error" @enderror>
                        @error($field)
                            <p id="empleado-{{ $field }}-error" class="companies-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div class="companies-field">
                    <label for="activo">Estado</label>
                    <select id="activo" name="activo" x-model="estadoEmpleado" required
                        @error('activo') aria-invalid="true" aria-describedby="empleado-activo-error" @enderror>
                        <option value="1" @selected($estado === '1')>Activo</option>
                        <option value="0" @selected($estado === '0')>Inactivo</option>
                    </select>
                    @error('activo')
                        <p id="empleado-activo-error" class="companies-field-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                @if ($editing && $empleado->activo)
                    <div class="companies-field" x-show="estadoEmpleado === '0'" @unless ($estado === '0') x-cloak @endunless>
                        <label for="fecha_salida">Fecha efectiva de salida</label>
                        <input type="date" id="fecha_salida" name="fecha_salida" max="{{ \Modules\Organizacion\Support\FechaOperativa::hoy()->toDateString() }}"
                            value="{{ is_scalar($fechaSalida) ? $fechaSalida : '' }}"
                            :disabled="estadoEmpleado !== '0'" :required="estadoEmpleado === '0'"
                            aria-describedby="empleado-salida-ayuda{{ $errors->has('fecha_salida') ? ' empleado-salida-error' : '' }}"
                            @error('fecha_salida') aria-invalid="true" @enderror>
                        <p id="empleado-salida-ayuda" class="companies-field-help">
                            Primer día en que el empleado deja de estar activo. Sus asignaciones en curso se cierran el día anterior.
                        </p>
                        @error('fecha_salida')
                            <p id="empleado-salida-error" class="companies-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </div>

            <div class="companies-field employee-photo-field">
                @if ($fotoUrl !== null)
                    <img class="employee-photo" src="{{ $fotoUrl }}" alt="Foto actual del empleado"
                        width="112" height="112" decoding="async">
                @endif
                <label for="foto">{{ $fotoUrl !== null ? 'Reemplazar foto' : 'Foto del empleado' }} <span>(opcional)</span></label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
                    aria-describedby="empleado-foto-ayuda{{ $errors->has('foto') ? ' empleado-foto-error' : '' }}"
                    @error('foto') aria-invalid="true" @enderror>
                <p id="empleado-foto-ayuda" class="companies-field-help">Formato cuadrado (1:1), por ejemplo 600 × 600. JPG, PNG o WebP de hasta 2 MB.</p>
                @error('foto')
                    <p id="empleado-foto-error" class="companies-field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="companies-form-actions">
                <a class="companies-control" href="{{ route('organizacion.empleados.index') }}">Cancelar</a>
                <button class="companies-primary" type="submit">{{ $editing ? 'Guardar cambios' : 'Registrar empleado' }}</button>
            </div>
        </form>
    </section>
</x-app-layout>
