<?php

namespace Modules\Organizacion\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Organizacion\Models\Asignacion;

class AsignacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $asignacion = $this->route('asignacion');

        return $asignacion instanceof Asignacion
            ? $this->user()->can('update', $asignacion)
            : $this->user()->can('create', Asignacion::class);
    }

    protected function getRedirectUrl(): string
    {
        return $this->urlDelFormulario();
    }

    public function urlDelFormulario(): string
    {
        $empleado = $this->route('empleado');
        $asignacion = $this->route('asignacion');

        return $asignacion
            ? route('organizacion.empleados.asignaciones.edit', [$empleado, $asignacion])
            : route('organizacion.empleados.asignaciones.create', array_filter([
                'empleado' => $empleado, 'puesto' => $this->input('puesto_id'), 'traslado' => $this->input('traslado_desde'),
            ], fn ($valor) => $valor instanceof Model || is_scalar($valor)));
    }

    public function rules(): array
    {
        $edicion = $this->route('asignacion');
        $fin = ['nullable', 'date_format:Y-m-d', $edicion
            ? 'after_or_equal:'.$edicion->fecha_inicio->toDateString()
            : 'after_or_equal:fecha_inicio'];

        return [
            'puesto_id' => $edicion ? ['prohibited'] : ['required', 'integer', 'min:1'],
            'traslado_desde' => $edicion ? ['prohibited'] : ['nullable', 'integer', 'min:1'],
            'fecha_inicio' => $edicion ? ['prohibited'] : ['required', 'date_format:Y-m-d'],
            'fecha_cambio' => $edicion ? ['nullable', 'date_format:Y-m-d'] : ['prohibited'],
            'fecha_fin' => $this->boolean('temporal') ? ['required', ...$fin] : $fin,
            'principal' => ['required', 'boolean'],
            'temporal' => ['required', 'boolean'],
            'activo' => $edicion ? ['required', 'boolean'] : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['principal.required' => 'Selecciona si la asignación es principal o secundaria.'];
    }

    public function attributes(): array
    {
        return ['puesto_id' => 'puesto', 'fecha_inicio' => 'fecha de inicio', 'fecha_fin' => 'fecha de finalización', 'fecha_cambio' => 'fecha efectiva del cambio'];
    }
}
