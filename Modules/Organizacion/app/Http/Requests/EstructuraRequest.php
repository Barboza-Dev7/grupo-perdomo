<?php

namespace Modules\Organizacion\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Organizacion\Models\Area;
use Modules\Organizacion\Models\Departamento;

class EstructuraRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->esDepartamento()) {
            $departamento = $this->route('departamento');

            return $departamento instanceof Departamento
                ? $this->user()->can('update', $departamento)
                : $this->user()->can('create', Departamento::class);
        }

        $area = $this->route('area');

        return $area instanceof Area
            ? $this->user()->can('update', $area)
            : $this->user()->can('create', Area::class);
    }

    protected function prepareForValidation(): void
    {
        $nombre = $this->input('nombre');

        if (is_string($nombre)) {
            $this->merge(['nombre' => str($nombre)->squish()->toString()]);
        }
    }

    public function rules(): array
    {
        $rules = [
            'nombre' => ['bail', 'required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string'],
            'activo' => ['required', 'boolean'],
        ];

        if (! $this->esDepartamento()) {
            $rules['nombre'][] = $this->nombreDeAreaUnico(...);
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Ingresa el nombre.',
            'nombre.string' => 'El nombre debe ser texto.',
            'nombre.max' => 'El nombre puede tener hasta 100 caracteres.',
            'descripcion.string' => 'La descripción debe ser texto.',
            'activo.required' => 'Selecciona un estado.',
            'activo.boolean' => 'Selecciona un estado válido.',
        ];
    }

    private function esDepartamento(): bool
    {
        return $this->routeIs('organizacion.areas.departamentos.*');
    }

    private function nombreDeAreaUnico(string $attribute, string $value, Closure $fail): void
    {
        $area = $this->route('area');
        $query = Area::query()->whereRaw('lower(nombre) = lower(?)', [$value]);

        if ($area instanceof Area) {
            $query->whereKeyNot($area->getKey());
        }

        if ($query->exists()) {
            $fail('Ya existe un área con este nombre.');
        }
    }
}
