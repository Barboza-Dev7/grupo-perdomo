<?php

namespace Modules\Organizacion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Support\ImageStorage;

class EmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $empresa = $this->route('empresa');

        return $empresa instanceof Empresa
            ? $this->user()->can('update', $empresa)
            : $this->user()->can('create', Empresa::class);
    }

    protected function prepareForValidation(): void
    {
        $nit = $this->input('nit');

        if (is_string($nit)) {
            $this->merge(['nit' => str_replace(['.', '-', ' '], '', $nit)]);
        }
    }

    public function rules(): array
    {
        $uniqueNit = Rule::unique(Empresa::class, 'nit');
        $empresa = $this->route('empresa');

        if ($empresa instanceof Empresa) {
            $uniqueNit->ignore($empresa);
        }

        return [
            'razon_social' => ['required', 'string', 'max:200'],
            'nombre_comercial' => ['nullable', 'string', 'max:150'],
            'nit' => ['required', 'string', 'min:2', 'max:20', 'regex:/^[0-9]+$/D', $uniqueNit],
            'logo' => ImageStorage::RULES,
            'activa' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'razon_social.required' => 'Ingresa la razón social.',
            'razon_social.string' => 'La razón social debe ser texto.',
            'razon_social.max' => 'La razón social puede tener hasta 200 caracteres.',
            'nombre_comercial.string' => 'El nombre comercial debe ser texto.',
            'nombre_comercial.max' => 'El nombre comercial puede tener hasta 150 caracteres.',
            'nit.required' => 'Ingresa el NIT.',
            'nit.string' => 'Ingresa el NIT como texto.',
            'nit.min' => 'El NIT debe tener al menos 2 dígitos.',
            'nit.max' => 'El NIT puede tener hasta 20 dígitos.',
            'nit.regex' => 'Ingresa el NIT con números. Puedes usar puntos, espacios y guion.',
            'nit.unique' => 'Ya existe una empresa con este NIT.',
            'activa.required' => 'Selecciona el estado de la empresa.',
            'activa.boolean' => 'Selecciona un estado válido.',
            ...ImageStorage::MESSAGES,
        ];
    }
}
