<?php

namespace Modules\Organizacion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Organizacion\Models\Puesto;

class PuestoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $puesto = $this->route('puesto');

        return $puesto instanceof Puesto
            ? $this->user()->can('update', $puesto)
            : $this->user()->can('create', Puesto::class);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'empresa_id' => ['required_unless:cobertura,empresas,grupo', 'nullable', 'integer', 'min:1'],
            'cobertura' => ['sometimes', 'required', 'in:empresa,empresas,grupo'],
            'toda_empresa' => ['sometimes', 'boolean'],
            'empresas_cobertura' => ['sometimes', 'array'],
            'empresas_cobertura.*' => ['required', 'integer', 'min:1', 'distinct'],
            'sedes_cobertura' => ['sometimes', 'array'],
            'sedes_cobertura.*' => ['required', 'integer', 'min:1', 'distinct'],
            'sede_id' => ['nullable', 'integer', 'min:1'],
            'cargo_id' => ['required', 'integer', 'min:1'],
            'puesto_superior_id' => ['nullable', 'integer', 'min:1'],
            'activo' => ['required', 'boolean'],
            'cantidad' => $this->route('puesto') ? ['prohibited'] : ['sometimes', 'integer', 'between:1,100'],
            'nombres_confirmados' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return ['empresa_id' => 'empresa', 'sede_id' => 'sede', 'cargo_id' => 'cargo', 'puesto_superior_id' => 'puesto superior'];
    }
}
