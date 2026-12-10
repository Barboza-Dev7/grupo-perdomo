<?php

namespace Modules\Organizacion\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Organizacion\Models\Asignacion;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Sede;

final class GuardarAsignacion
{
    private const DUPLICADA = 'Ya existe una asignación para este empleado, empresa, sede y cargo en un periodo que coincide.';

    public function __invoke(Empleado $empleado, ?Asignacion $asignacion, array $datos): int
    {
        $varias = (bool) ($datos['varias_empresas'] ?? false);
        $empresas = $varias ? $datos['empresa_ids'] : [$datos['empresa_id']];
        $supervisores = $datos['supervisores_empresa'] ?? [];
        if ($varias) {
            $datos['sede_id'] = null;
        }
        unset($datos['empresa_ids'], $datos['varias_empresas'], $datos['supervisores_empresa']);
        $datos += ['sede_id' => null, 'supervisor_asignacion_id' => null, 'fecha_fin' => null];
        sort($empresas, SORT_NUMERIC);

        try {
            DB::transaction(function () use ($empleado, $asignacion, $datos, $empresas, $varias, $supervisores): void {
                $empleado = Empleado::query()->lockForUpdate()->findOrFail($empleado->id);
                foreach ($empresas as $empresa) {
                    $registro = $asignacion === null
                        ? $empleado->asignaciones()->make()
                        : $empleado->asignaciones()->lockForUpdate()->findOrFail($asignacion->id);
                    $valores = [
                        ...$datos,
                        'empresa_id' => $empresa,
                        'supervisor_asignacion_id' => $varias ? ($supervisores[$empresa] ?? null) : $datos['supervisor_asignacion_id'],
                    ];
                    $this->validar($empleado, $registro, $valores, $varias);
                    $registro->fill($valores)->save();
                }
            }, attempts: 3);
        } catch (QueryException $exception) {
            $mensaje = match (true) {
                str_contains($exception->getMessage(), 'asignaciones_periodo_excl') => ['cargo_id' => self::DUPLICADA],
                str_contains($exception->getMessage(), 'asignaciones_sede_empresa_foreign') => ['sede_id' => 'La sede debe pertenecer a la empresa indicada.'],
                str_contains($exception->getMessage(), 'asignaciones_supervisor_empresa_foreign') => [
                    'empresa_id' => 'La asignación y sus relaciones de supervisión deben pertenecer a la misma empresa.',
                ],
                default => null,
            };

            if ($mensaje === null) {
                throw $exception;
            }

            throw ValidationException::withMessages($mensaje);
        }

        return count($empresas);
    }

    private function validar(Empleado $empleado, Asignacion $asignacion, array $datos, bool $varias): void
    {
        if ($asignacion->exists && (int) $asignacion->empresa_id !== (int) $datos['empresa_id']
            && Asignacion::query()->where('supervisor_asignacion_id', $asignacion->id)->exists()) {
            throw ValidationException::withMessages([
                'empresa_id' => 'Esta asignación tiene registros de supervisión vinculados. Conserva su empresa y registra el traslado en una nueva asignación.',
            ]);
        }

        $this->protegerVigenciaSupervisor($asignacion, $datos);

        // Cerrar una asignación conserva sus vínculos aunque el catálogo haya cambiado.
        if ($asignacion->exists && ! (bool) $datos['activo'] && $this->conservaAsignacion($asignacion, $datos)) {
            return;
        }

        $errores = [];
        if (! $empleado->activo) {
            $errores['empleado'] = 'El empleado debe estar activo para asignarle un cargo.';
        }
        $empresa = Empresa::query()->find($datos['empresa_id'], ['id', 'activa', 'razon_social']);
        if (! $empresa?->activa) {
            $errores[$varias ? 'empresa_ids' : 'empresa_id'] = $empresa
                ? "La empresa {$empresa->razon_social} está inactiva."
                : 'Una de las empresas seleccionadas ya no está disponible.';
        }
        $cargo = Cargo::query()->where('activo', true)->find($datos['cargo_id']);
        if ($cargo === null) {
            $errores['cargo_id'] = 'Selecciona un cargo activo.';
        }

        if ($datos['sede_id'] !== null) {
            $sede = Sede::query()->where('empresa_id', $datos['empresa_id'])->where('activo', true)->find($datos['sede_id']);
            if ($sede === null) {
                $errores['sede_id'] = 'Selecciona una sede activa de la empresa indicada.';
            } elseif ($cargo && ! $sede->areas()->whereKey($cargo->area_id)->wherePivot('activo', true)->exists()) {
                $errores['cargo_id'] = 'El área del cargo debe estar habilitada en la sede.';
            }
        }

        if ($datos['supervisor_asignacion_id'] !== null && ! $this->supervisorValido($empleado, $asignacion, $datos)) {
            $campo = $varias ? "supervisores_empresa.{$datos['empresa_id']}" : 'supervisor_asignacion_id';
            $errores[$campo] = $varias && $empresa
                ? "El supervisor de {$empresa->razon_social} debe tener una asignación vigente en esa empresa en la fecha de inicio y cumplir la jerarquía."
                : 'Elige otro empleado con una asignación vigente en la empresa en la fecha de inicio y sin un ciclo de supervisión.';
        }

        if ((bool) $datos['activo'] && ! isset($errores['cargo_id']) && Asignacion::query()
            ->where('empleado_id', $empleado->id)->where('empresa_id', $datos['empresa_id'])
            ->where('sede_id', $datos['sede_id'])->where('cargo_id', $datos['cargo_id'])
            ->coincidenPeriodo($datos['fecha_inicio'], $datos['fecha_fin'])
            ->when($asignacion->exists, fn ($query) => $query->whereKeyNot($asignacion->id))->exists()) {
            $errores['cargo_id'] = $varias && $empresa
                ? "El periodo coincide con otra asignación corporativa para este cargo en {$empresa->razon_social}."
                : self::DUPLICADA;
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }
    }

    private function protegerVigenciaSupervisor(Asignacion $asignacion, array $datos): void
    {
        if (! $asignacion->exists || ! $asignacion->activo) {
            return;
        }

        $inicioAnterior = max(today()->toDateString(), $asignacion->fecha_inicio->toDateString());
        $finAnterior = $asignacion->fecha_fin?->toDateString();
        if ($finAnterior !== null && $finAnterior < $inicioAnterior) {
            return;
        }

        $periodos = [];
        if (! (bool) $datos['activo']) {
            $periodos[] = [$inicioAnterior, $finAnterior];
        } else {
            if ($datos['fecha_inicio'] > $inicioAnterior) {
                $hasta = Carbon::createFromFormat('Y-m-d', $datos['fecha_inicio'])->subDay()->toDateString();
                $periodos[] = [$inicioAnterior, $finAnterior === null ? $hasta : min($hasta, $finAnterior)];
            }
            if ($datos['fecha_fin'] !== null && ($finAnterior === null || $datos['fecha_fin'] < $finAnterior)) {
                $desde = Carbon::createFromFormat('Y-m-d', $datos['fecha_fin'])->addDay()->toDateString();
                $periodos[] = [max($inicioAnterior, $desde), $finAnterior];
            }
        }

        foreach ($periodos as [$desde, $hasta]) {
            if (Asignacion::query()->where('supervisor_asignacion_id', $asignacion->id)->coincidenPeriodo($desde, $hasta)->exists()) {
                throw ValidationException::withMessages([
                    'fecha_fin' => 'El supervisor tiene asignaciones a cargo en el periodo que se cerraría. Reasigna o finaliza esas asignaciones primero.',
                ]);
            }
        }
    }

    private function conservaAsignacion(Asignacion $asignacion, array $datos): bool
    {
        foreach (['empresa_id', 'sede_id', 'cargo_id', 'supervisor_asignacion_id'] as $campo) {
            if ((int) $asignacion->{$campo} !== (int) $datos[$campo]) {
                return false;
            }
        }

        return $asignacion->fecha_inicio->toDateString() === $datos['fecha_inicio'];
    }

    private function supervisorValido(Empleado $empleado, Asignacion $asignacion, array $datos): bool
    {
        $supervisor = Asignacion::query()->where('empresa_id', $datos['empresa_id'])
            ->where('empleado_id', '<>', $empleado->id)
            ->vigentes($datos['fecha_inicio'])->lockForUpdate()->find($datos['supervisor_asignacion_id']);

        if ($supervisor === null) {
            return false;
        }

        $visitados = array_fill_keys($asignacion->exists ? [$asignacion->id] : [], true);
        while ($supervisor !== null) {
            if (isset($visitados[$supervisor->id]) || (int) $supervisor->empleado_id === $empleado->id) {
                return false;
            }
            $visitados[$supervisor->id] = true;
            $supervisor = $supervisor->supervisor_asignacion_id === null
                ? null
                : Asignacion::query()->lockForUpdate()->find($supervisor->supervisor_asignacion_id);
        }

        return true;
    }
}
