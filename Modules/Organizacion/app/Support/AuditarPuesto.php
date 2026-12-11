<?php

namespace Modules\Organizacion\Support;

use Modules\Organizacion\Models\Puesto;

final class AuditarPuesto
{
    public static function registrar(Puesto $puesto, string $tipo, array $datos): void
    {
        $puesto->eventos()->create([
            'tipo' => $tipo,
            'datos' => $datos,
            'usuario_id' => auth()->id(),
            'created_at' => now(),
        ]);
    }
}
