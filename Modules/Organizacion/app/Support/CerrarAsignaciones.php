<?php

namespace Modules\Organizacion\Support;

use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\Organizacion\Models\Asignacion;
use Modules\Organizacion\Models\Empleado;

final class CerrarAsignaciones
{
    public function porSalida(Empleado $empleado, string $fechaSalida): void
    {
        $asignaciones = $empleado->asignaciones()->coincidenPeriodo($fechaSalida)
            ->orderBy('id')->lockForUpdate()->get(['id']);

        if ($asignaciones->isEmpty()) {
            return;
        }

        $ids = $asignaciones->modelKeys();
        if (Asignacion::query()->whereIn('supervisor_asignacion_id', $ids)->coincidenPeriodo($fechaSalida)->exists()) {
            throw ValidationException::withMessages([
                'fecha_salida' => 'Este empleado tiene personal a cargo en la fecha de salida o después. Reasigna o finaliza esas asignaciones antes de desactivarlo.',
            ]);
        }

        $ultimoDia = Carbon::createFromFormat('Y-m-d', $fechaSalida)->subDay()->toDateString();
        $empleado->asignaciones()->whereKey($ids)->whereDate('fecha_inicio', '<', $fechaSalida)
            ->update(['fecha_fin' => $ultimoDia]);
        $empleado->asignaciones()->whereKey($ids)->whereDate('fecha_inicio', '>=', $fechaSalida)
            ->update(['activo' => false]);
    }
}
