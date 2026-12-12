<?php

namespace Modules\Organizacion\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Organizacion\Models\Asignacion;
use Modules\Organizacion\Models\Empleado;
use Modules\Organizacion\Models\Puesto;

final class GuardarAsignacion
{
    public function __invoke(Empleado $empleado, ?Asignacion $asignacion, array $datos): Asignacion
    {
        try {
            return DB::transaction(function () use ($empleado, $asignacion, $datos): Asignacion {
                $empleado = Empleado::query()->lockForUpdate()->findOrFail($empleado->id);
                $registro = $asignacion ? $empleado->asignaciones()->lockForUpdate()->findOrFail($asignacion->id) : null;
                $origen = isset($datos['traslado_desde'])
                    ? $empleado->asignaciones()->lockForUpdate()->find($datos['traslado_desde'])
                    : null;
                if (isset($datos['traslado_desde']) && $origen === null) {
                    throw ValidationException::withMessages(['puesto_id' => 'La asignación de origen ya no está disponible.']);
                }

                $puestos = Puesto::query()->whereKey(array_filter([$registro?->puesto_id ?? $datos['puesto_id'], $origen?->puesto_id]))
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $puesto = $puestos->get($registro?->puesto_id ?? $datos['puesto_id']);
                if ($puesto === null) {
                    throw ValidationException::withMessages(['puesto_id' => 'Selecciona un puesto disponible.']);
                }

                $fechaCambio = $datos['fecha_cambio'] ?? null;
                unset($datos['traslado_desde'], $datos['fecha_cambio']);
                $datos += ['fecha_fin' => null, 'activo' => true];
                if ($registro === null) {
                    $this->validarAlta($empleado, $puesto);
                } else {
                    $this->validarEdicion($registro, $datos);
                    if ($this->requiereNuevoPeriodo($registro, $datos)) {
                        return $this->cambiarTipo($registro, $puesto, $empleado, $datos, $fechaCambio);
                    }
                }

                if ($origen !== null) {
                    $this->cerrarPorTraslado($origen, $puesto, $datos['fecha_inicio']);
                }

                $inicio = $registro?->fecha_inicio->toDateString() ?? $datos['fecha_inicio'];
                if ((bool) $datos['activo']) {
                    $this->validarOcupacion($puesto, $empleado, $registro, $inicio, $datos);
                }

                $registro ??= $empleado->asignaciones()->make(['puesto_id' => $puesto->id]);
                $antes = $registro->exists ? $registro->only(['fecha_inicio', 'fecha_fin', 'principal', 'temporal', 'activo']) : null;
                $registro->fill($datos)->save();
                AuditarPuesto::registrar($puesto, $antes === null ? 'asignado' : ((bool) $datos['activo'] ? 'ocupacion_actualizada' : 'asignacion_anulada'), [
                    'asignacion_id' => $registro->id, 'empleado_id' => $empleado->id,
                    'antes' => $antes, 'despues' => $registro->only(['fecha_inicio', 'fecha_fin', 'principal', 'temporal', 'activo']),
                ]);

                return $registro;
            }, attempts: 3);
        } catch (QueryException $exception) {
            $mensaje = match (true) {
                str_contains($exception->getMessage(), 'asignaciones_puesto_periodo_excl') => [
                    'puesto_id' => 'El puesto ya está ocupado en parte del periodo indicado.',
                ],
                str_contains($exception->getMessage(), 'asignaciones_principal_periodo_excl') => [
                    'principal' => 'El empleado ya tiene una asignación principal durante ese periodo.',
                ],
                default => null,
            };

            if ($mensaje === null) {
                throw $exception;
            }

            throw ValidationException::withMessages($mensaje);
        }
    }

    private function validarAlta(Empleado $empleado, Puesto $puesto): void
    {
        if (! $empleado->activo) {
            throw ValidationException::withMessages(['empleado' => 'El empleado debe estar activo para ocupar un puesto.']);
        }

        if (! Puesto::query()->habilitados()->whereKey($puesto->id)->exists()) {
            throw ValidationException::withMessages(['puesto_id' => 'El puesto debe estar activo, cubrir al menos una empresa activa y tener el cargo habilitado en su estructura.']);
        }
    }

    private function validarEdicion(Asignacion $registro, array $datos): void
    {
        $hoy = FechaOperativa::hoy()->toDateString();
        if (! $registro->activo || ($registro->fecha_fin && $registro->fecha_fin->toDateString() < $hoy)) {
            throw ValidationException::withMessages(['fecha_fin' => 'Esta asignación pertenece al historial. Registra una nueva asignación para otro periodo.']);
        }
        if (! (bool) $datos['activo'] && $registro->fecha_inicio->toDateString() < $hoy) {
            throw ValidationException::withMessages(['fecha_fin' => 'Indica el último día de trabajo para cerrar una asignación que ya comenzó.']);
        }
    }

    private function requiereNuevoPeriodo(Asignacion $registro, array $datos): bool
    {
        return (bool) $datos['activo'] && $registro->fecha_inicio->toDateString() < FechaOperativa::hoy()->toDateString()
            && ($registro->principal !== (bool) $datos['principal'] || $registro->temporal !== (bool) $datos['temporal']);
    }

    private function cambiarTipo(Asignacion $registro, Puesto $puesto, Empleado $empleado, array $datos, ?string $fechaCambio): Asignacion
    {
        $hoy = FechaOperativa::hoy()->toDateString();
        $inicio = $fechaCambio ?? $hoy;
        if ($inicio < $hoy || ($registro->fecha_fin && $inicio > $registro->fecha_fin->toDateString())) {
            throw ValidationException::withMessages(['fecha_cambio' => 'El cambio debe empezar hoy o en una fecha futura dentro del periodo vigente.']);
        }
        if ($datos['fecha_fin'] !== null && $datos['fecha_fin'] < $inicio) {
            throw ValidationException::withMessages(['fecha_fin' => 'El último día no puede ser anterior al inicio del cambio.']);
        }

        $this->validarOcupacion($puesto, $empleado, $registro, $inicio, $datos);
        $antes = $registro->only(['fecha_inicio', 'fecha_fin', 'principal', 'temporal', 'activo']);
        $registro->update(['fecha_fin' => Carbon::createFromFormat('Y-m-d', $inicio)->subDay()->toDateString()]);
        $nuevo = $empleado->asignaciones()->make([...$datos, 'puesto_id' => $puesto->id, 'fecha_inicio' => $inicio]);
        $nuevo->continuidad_acceso_id = $registro->continuidad_acceso_id ?? $registro->id;
        $nuevo->save();
        AuditarPuesto::registrar($puesto, 'tipo_asignacion_actualizado', [
            'asignacion_id' => $registro->id,
            'asignacion_nueva_id' => $nuevo->id,
            'fecha_cambio' => $inicio,
            'antes' => $antes,
            'despues' => $nuevo->only(['fecha_inicio', 'fecha_fin', 'principal', 'temporal', 'activo']),
        ]);

        return $nuevo;
    }

    private function validarOcupacion(Puesto $puesto, Empleado $empleado, ?Asignacion $registro, string $inicio, array $datos): void
    {
        $periodo = fn ($query) => $query->coincidenPeriodo($inicio, $datos['fecha_fin'])
            ->when($registro !== null, fn ($excluir) => $excluir->whereKeyNot($registro->id));

        if ($periodo($puesto->asignaciones())->exists()) {
            throw ValidationException::withMessages(['puesto_id' => 'El puesto ya está ocupado en parte del periodo indicado.']);
        }

        if ((bool) $datos['principal'] && $periodo($empleado->asignaciones()->where('principal', true))->exists()) {
            throw ValidationException::withMessages(['principal' => 'El empleado ya tiene una asignación principal durante ese periodo.']);
        }
    }

    private function cerrarPorTraslado(Asignacion $origen, Puesto $destino, string $inicio): void
    {
        $hasta = Carbon::createFromFormat('Y-m-d', $inicio)->subDay()->toDateString();
        if (! $origen->vigenteEn($hasta) || $origen->puesto_id === $destino->id) {
            throw ValidationException::withMessages(['puesto_id' => 'Elige otro puesto y una fecha posterior al inicio, mientras la asignación de origen esté vigente.']);
        }

        $finAnterior = $origen->fecha_fin?->toDateString();
        $origen->update(['fecha_fin' => $hasta]);
        AuditarPuesto::registrar($origen->puesto, 'traslado', [
            'asignacion_id' => $origen->id, 'empleado_id' => $origen->empleado_id,
            'fecha_fin_anterior' => $finAnterior, 'fecha_fin' => $hasta, 'puesto_destino_id' => $destino->id,
        ]);
    }
}
