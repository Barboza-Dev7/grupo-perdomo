<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class ActividadAcceso
{
    public const ACCIONES = [
        'sesion.inicio' => 'Inició sesión',
        'sesion.salida' => 'Cerró su sesión',
        'sesion.revocada' => 'Cerró una sesión de forma remota',
        'sesiones.revocadas' => 'Cerró todas las sesiones de una cuenta',
        'cuenta.bloqueada' => 'Bloqueó una cuenta',
        'cuenta.habilitada' => 'Habilitó una cuenta',
        'rol.creado' => 'Creó un rol',
        'rol.editado' => 'Editó un rol',
        'autorizacion.concedida' => 'Concedió una autorización',
        'autorizacion.revocada' => 'Revocó una autorización',
    ];

    public function registrar(string $accion, string $recurso, ?int $id, array $detalle = [], ?int $actor = null, ?string $sesion = null): void
    {
        DB::table('actividad_acceso')->insert([
            'actor_id' => $actor ?? auth()->id(),
            'accion' => $accion,
            'recurso' => $recurso,
            'recurso_id' => $id,
            'sesion_huella' => $sesion === null ? null : hash('sha256', $sesion),
            'detalle' => json_encode($detalle, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
