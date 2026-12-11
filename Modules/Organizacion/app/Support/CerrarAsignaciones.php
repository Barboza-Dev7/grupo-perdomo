<?php

namespace Modules\Organizacion\Support;

use Illuminate\Support\Carbon;
use Modules\Organizacion\Models\Empleado;

final class CerrarAsignaciones
{
    public function porSalida(Empleado $empleado, string $fechaSalida): void
    {
        $asignaciones = $empleado->asignaciones()->coincidenPeriodo($fechaSalida)
            ->with('puesto')->orderBy('id')->lockForUpdate()->get();
        $ultimoDia = Carbon::createFromFormat('Y-m-d', $fechaSalida)->subDay()->toDateString();

        foreach ($asignaciones as $asignacion) {
            $comenzo = $asignacion->fecha_inicio->toDateString() < $fechaSalida;
            $asignacion->update($comenzo ? ['fecha_fin' => $ultimoDia] : ['activo' => false]);
            AuditarPuesto::registrar($asignacion->puesto, $comenzo ? 'salida' : 'asignacion_anulada', [
                'asignacion_id' => $asignacion->id, 'empleado_id' => $empleado->id,
                'fecha_salida' => $fechaSalida, 'fecha_fin' => $asignacion->fecha_fin?->toDateString(),
            ]);
        }
    }
}
