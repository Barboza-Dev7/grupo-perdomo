<?php

namespace Modules\Organizacion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Sede;

class SedeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $sede = $this->route('sede');

        return $sede instanceof Sede
            ? $this->user()->can('update', $sede)
            : $this->user()->can('create', Sede::class);
    }

    public function rules(): array
    {
        return [
            'empresa_id' => ['bail', 'required', 'integer', Rule::exists(Empresa::class, 'id')],
            'nombre' => ['required', 'string', 'max:150'],
            'departamento' => ['required', 'string', 'max:100'],
            'ciudad' => ['required', 'string', 'max:100'],
            'direccion' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'activo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'empresa_id.required' => 'Selecciona una empresa.',
            'empresa_id.integer' => 'Selecciona una empresa válida.',
            'empresa_id.exists' => 'La empresa seleccionada ya no está disponible.',
            'nombre.required' => 'Ingresa el nombre de la sede.',
            'departamento.required' => 'Escribe el departamento.',
            'ciudad.required' => 'Escribe la ciudad.',
            'direccion.required' => 'Escribe la dirección.',
            'activo.required' => 'Selecciona el estado de la sede.',
            'activo.boolean' => 'Selecciona un estado válido.',
            '*.string' => 'El campo :attribute debe ser texto.',
            '*.max' => 'El campo :attribute puede tener hasta :max caracteres.',
        ];
    }

    public function attributes(): array
    {
        return [
            'direccion' => 'dirección',
            'telefono' => 'teléfono',
        ];
    }
}
