<div class="companies-field">
    <label for="usuario-empleado">Empleado</label>
    <select id="usuario-empleado" name="empleado_id" @if ($obligatorio ?? false) required @endif>
        <option value="">{{ ($obligatorio ?? false) ? 'Selecciona un empleado' : 'Sin empleado vinculado' }}</option>
        @foreach ($empleados as $empleado)
            <option value="{{ $empleado->id }}" @selected((string) old('empleado_id') === (string) $empleado->id)>
                {{ $empleado->apellidos }}, {{ $empleado->nombres }} · {{ $empleado->numero_documento }}
            </option>
        @endforeach
    </select>
</div>
