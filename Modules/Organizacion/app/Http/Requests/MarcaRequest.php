<?php

namespace Modules\Organizacion\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Organizacion\Models\Marca;
use Modules\Organizacion\Support\ImageStorage;

class MarcaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $marca = $this->route('marca');

        return $marca instanceof Marca
            ? $this->user()->can('update', $marca)
            : $this->user()->can('create', Marca::class);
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
        return [
            'nombre' => ['bail', 'required', 'string', 'max:100', $this->uniqueName(...)],
            'descripcion' => ['nullable', 'string'],
            'logo' => ImageStorage::RULES,
            'activo' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Ingresa el nombre de la marca.',
            'nombre.string' => 'El nombre debe ser texto.',
            'nombre.max' => 'El nombre puede tener hasta 100 caracteres.',
            'descripcion.string' => 'La descripción debe ser texto.',
            'activo.required' => 'Selecciona el estado de la marca.',
            'activo.boolean' => 'Selecciona un estado válido.',
            ...ImageStorage::MESSAGES,
        ];
    }

    private function uniqueName(string $attribute, string $value, Closure $fail): void
    {
        $marca = $this->route('marca');

        $query = Marca::query()->whereRaw('lower(nombre) = lower(?)', [$value]);

        if ($marca instanceof Marca) {
            $query->whereKeyNot($marca->getKey());
        }

        if ($query->exists()) {
            $fail('Ya existe una marca con este nombre.');
        }
    }
}
