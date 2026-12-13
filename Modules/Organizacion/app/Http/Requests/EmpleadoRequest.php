<?php

namespace Modules\Organizacion\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Support\FechaOperativa;

class EmpleadoRequest extends FormRequest
{
    public const DOCUMENTO_DUPLICADO = 'Ya existe un empleado con ese tipo y número de documento.';

    public function authorize(): bool
    {
        $empleado = $this->route('empleado');

        return $empleado instanceof Empleado
            ? $this->user()->can('update', $empleado)
            : $this->user()->can('create', Empleado::class);
    }

    protected function prepareForValidation(): void
    {
        $tipoDocumento = $this->input('tipo_documento');
        if (is_string($tipoDocumento)) {
            $this->merge(['tipo_documento' => str($tipoDocumento)->trim()->upper()->toString()]);
        }

        foreach (['nombres', 'apellidos'] as $campo) {
            $valor = $this->input($campo);
            if (is_string($valor)) {
                $this->merge([$campo => str($valor)->squish()->toString()]);
            }
        }
    }

    public function rules(): array
    {
        $tipoDocumento = $this->input('tipo_documento');
        $documentoUnico = Rule::unique(Empleado::class, 'numero_documento')
            ->where('tipo_documento', is_string($tipoDocumento) ? $tipoDocumento : '');
        $empleado = $this->route('empleado');
        $tiposDocumento = Empleado::TIPOS_DOCUMENTO;
        $esBaja = $empleado instanceof Empleado && $empleado->activo
            && in_array($this->input('activo'), [false, 0, '0'], true);

        if ($empleado instanceof Empleado) {
            $documentoUnico->ignore($empleado);
            $tiposDocumento[] = $empleado->tipo_documento;
        }

        return [
            'tipo_documento' => ['required', 'string', 'max:10', Rule::in($tiposDocumento)],
            'numero_documento' => ['bail', 'required', 'string', 'max:30', $documentoUnico],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'string', 'max:255', 'email'],
            'foto' => ['bail', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:ratio=1/1,max_width=4096,max_height=4096'],
            'activo' => ['required', 'boolean'],
            'fecha_salida' => $esBaja ? ['required', 'date_format:Y-m-d', 'before_or_equal:'.FechaOperativa::hoy()->toDateString()] : ['exclude'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tipo_documento' => 'tipo de documento',
            'numero_documento' => 'número de documento',
            'telefono' => 'teléfono',
            'correo' => 'correo electrónico',
            'activo' => 'estado',
            'fecha_salida' => 'fecha efectiva de salida',
        ];
    }

    public function messages(): array
    {
        return [
            'numero_documento.unique' => self::DOCUMENTO_DUPLICADO,
            'fecha_salida.required' => 'Indica el primer día en que el empleado deja de estar activo.',
            'fecha_salida.date_format' => 'Selecciona una fecha de salida válida.',
            'fecha_salida.before_or_equal' => 'La fecha de salida debe ser hoy o una fecha anterior.',
            'foto.image' => 'Selecciona una imagen válida.',
            'foto.mimes' => 'La foto debe ser JPG, PNG o WebP.',
            'foto.max' => 'La foto puede pesar hasta 2 MB.',
            'foto.dimensions' => 'La foto debe ser cuadrada y medir como máximo 4096 × 4096 píxeles.',
            'foto.uploaded' => 'No se pudo cargar la foto. Comprueba su tamaño.',
        ];
    }
}
