<?php

namespace Modules\Organizacion\Support;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Validation\ValidationException;
use Modules\Organizacion\Models\Sede;

class SedeConfiguracion
{
    public function actualizar(Sede $sede, array $datos): void
    {
        $sede->getConnection()->transaction(function () use ($sede, $datos): void {
            $sede = Sede::query()->lockForUpdate()->findOrFail($sede->getKey());

            $this->guardar($sede->areas(), $datos['areas'] ?? [], 'areas', 'Selecciona áreas activas del catálogo.');
            $this->guardar($sede->marcas(), $datos['marcas'] ?? [], 'marcas', 'Selecciona marcas activas del catálogo.');
        }, 3);
    }

    private function guardar(BelongsToMany $relacion, array $seleccion, string $campo, string $mensaje): void
    {
        $catalogoActivo = $relacion->getRelated()->newQuery()->where('activo', true);
        $seleccion = array_map('intval', $seleccion);
        sort($seleccion);

        if ($seleccion !== []) {
            $validas = (clone $catalogoActivo)->whereKey($seleccion)->orderBy('id')->sharedLock()->pluck('id');

            if ($validas->count() !== count($seleccion)) {
                throw ValidationException::withMessages([$campo => $mensaje]);
            }
        }

        $clave = $relacion->getRelatedPivotKeyName();
        $asignadas = $relacion->newPivotQuery()->where('activo', true);
        $yaActivas = (clone $asignadas)->whereIn($clave, $seleccion)->pluck($clave)->all();

        // Las asociaciones de catálogos desactivados se conservan para cuando vuelvan a estar disponibles.
        $asignadas->whereIn($clave, $catalogoActivo->select('id'))
            ->whereNotIn($clave, $seleccion)
            ->update(['activo' => false, 'updated_at' => now()]);

        $porActivar = array_diff($seleccion, $yaActivas);

        if ($porActivar !== []) {
            $relacion->syncWithoutDetaching(array_fill_keys($porActivar, ['activo' => true]));
        }
    }
}
