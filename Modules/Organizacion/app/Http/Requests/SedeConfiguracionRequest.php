<?php

namespace Modules\Organizacion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SedeConfiguracionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('sede'));
    }

    public function rules(): array
    {
        return [
            'areas' => ['sometimes', 'array', 'list'],
            'areas.*' => ['bail', 'required', 'integer', 'min:1', 'distinct'],
            'marcas' => ['sometimes', 'array', 'list'],
            'marcas.*' => ['bail', 'required', 'integer', 'min:1', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return [
            'areas.*' => 'Selecciona áreas válidas del catálogo.',
            'areas.array' => 'Selecciona áreas válidas del catálogo.',
            'areas.list' => 'Selecciona áreas válidas del catálogo.',
            'marcas.*' => 'Selecciona marcas válidas del catálogo.',
            'marcas.array' => 'Selecciona marcas válidas del catálogo.',
            'marcas.list' => 'Selecciona marcas válidas del catálogo.',
        ];
    }
}
