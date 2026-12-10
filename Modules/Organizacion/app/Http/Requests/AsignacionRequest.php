<?php

namespace Modules\Organizacion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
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
            : route('organizacion.empleados.asignaciones.create', $empleado);
    }

    public function rules(): array
    {
        $editando = $this->route('asignacion') instanceof Asignacion;
        $varias = ! $editando && $this->boolean('varias_empresas');
        $empresas = $this->input('empresa_ids');
        $empresas = is_array($empresas) ? array_filter($empresas, fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false) : [];

        return [
            'varias_empresas' => $editando ? ['prohibited'] : ['sometimes', 'boolean'],
            'empresa_id' => $varias ? ['prohibited'] : ['required', 'integer', 'min:1'],
            'empresa_ids' => $varias ? ['required', 'array', 'list', 'min:1'] : ['prohibited'],
            'empresa_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'sede_id' => $varias ? ['prohibited'] : ['nullable', 'integer', 'min:1'],
            'cargo_id' => ['required', 'integer', 'min:1'],
            'supervisor_asignacion_id' => $varias ? ['prohibited'] : ['nullable', 'integer', 'min:1'],
            'supervisores_empresa' => $varias ? [Rule::array($empresas)] : ['prohibited'],
            'supervisores_empresa.*' => ['nullable', 'integer', 'min:1'],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
            'activo' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'empresa_id' => 'empresa', 'empresa_ids' => 'empresas seleccionadas',
            'empresa_ids.*' => 'empresa seleccionada', 'sede_id' => 'sede', 'cargo_id' => 'cargo',
            'supervisor_asignacion_id' => 'supervisor', 'fecha_inicio' => 'fecha de inicio',
            'fecha_fin' => 'fecha de finalización', 'activo' => 'estado',
        ];
    }
}
