<?php

namespace Modules\Organizacion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Departamento;

class CargoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $cargo = $this->route('cargo');

        return $cargo instanceof Cargo
            ? $this->user()->can('update', $cargo)
            : $this->user()->can('create', Cargo::class);
    }

    protected function prepareForValidation(): void
    {
        $cargo = $this->route('cargo');

        if ($cargo instanceof Cargo && $this->missing('departamento_id')) {
            $this->merge(['departamento_id' => $cargo->departamento_id]);
        }

        $nombre = $this->input('nombre');

        if (is_string($nombre)) {
            $this->merge(['nombre' => str($nombre)->squish()->toString()]);
        }
    }

    public function rules(): array
    {
        $area = filter_var($this->input('area_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return [
            'area_id' => ['bail', 'required', 'integer', 'min:1', Rule::exists(Area::class, 'id')],
            'departamento_id' => [
                'bail', 'nullable', 'integer', 'min:1',
                Rule::exists(Departamento::class, 'id')->where('area_id', $area ?: 0),
            ],
            'nombre' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'area_id.required' => 'Selecciona un área.',
            'area_id.integer' => 'Selecciona un área válida.',
            'area_id.min' => 'Selecciona un área válida.',
            'area_id.exists' => 'El área seleccionada ya no está disponible.',
            'departamento_id.integer' => 'Selecciona un departamento válido.',
            'departamento_id.min' => 'Selecciona un departamento válido.',
            'departamento_id.exists' => 'El departamento debe pertenecer al área seleccionada.',
            'nombre.required' => 'Ingresa el nombre del cargo.',
            'nombre.string' => 'El nombre del cargo debe ser texto.',
            'nombre.max' => 'El nombre del cargo puede tener hasta 100 caracteres.',
            'descripcion.string' => 'La descripción debe ser texto.',
            'activo.required' => 'Selecciona un estado.',
            'activo.boolean' => 'Selecciona un estado válido.',
        ];
    }
}
