<?php

namespace Modules\Organizacion\Support;

use Illuminate\Database\Eloquent\Collection;
use Modules\Organizacion\Models\Asignacion;

final class Organigrama
{
    /** @param Collection<int, Asignacion> $asignaciones */
    public function construir(Collection $asignaciones): array
    {
        $registros = $asignaciones->keyBy('id');
        $supervisores = $registros->map(fn (Asignacion $asignacion) => $registros->has($asignacion->supervisor_asignacion_id)
            ? $asignacion->supervisor_asignacion_id
            : null)->all();
        $this->cortarCiclos($supervisores);

        $catalogos = array_fill_keys(['empresa', 'sede', 'marca', 'area', 'departamento', 'cargo'], []);
        $nodos = [];
        foreach ($registros as $id => $asignacion) {
            $cargo = $asignacion->cargo;
            $empleado = $asignacion->empleado;

            $empresa = $this->registrar($catalogos['empresa'], $asignacion->empresa_id, $asignacion->empresa->razon_social);
            $sede = $asignacion->sede
                ? $this->registrar($catalogos['sede'], $asignacion->sede_id, $asignacion->sede->nombre)
                : null;
            $marcas = [];
            foreach ($asignacion->sede?->marcas ?? [] as $marca) {
                $marcas[] = $this->registrar($catalogos['marca'], $marca->id, $marca->nombre);
            }

            $nodos[] = [
                'id' => (string) $id,
                'supervisor' => $supervisores[$id] !== null ? (string) $supervisores[$id] : null,
                'estado' => match (true) {
                    $supervisores[$id] !== null => null,
                    $asignacion->supervisor_asignacion_id === null => 'sin-supervisor',
                    default => 'sin-enlace',
                },
                'nombre' => $empleado->nombres.' '.$empleado->apellidos,
                'foto' => $empleado->fotoUrl(),
                'perfil' => route('organizacion.empleados.show', $empleado),
                'empresa' => $empresa,
                'sede' => $sede,
                'marca' => $marcas,
                'area' => $this->registrar($catalogos['area'], $cargo->area_id, $cargo->area->nombre),
                'departamento' => $cargo->departamento
                    ? $this->registrar($catalogos['departamento'], $cargo->departamento_id, $cargo->departamento->nombre)
                    : null,
                'cargo' => $this->registrar($catalogos['cargo'], $cargo->id, $cargo->nombre),
            ];
        }

        return ['nodos' => $nodos, 'catalogos' => $catalogos];
    }

    private function registrar(array &$catalogo, int $id, string $nombre): string
    {
        $catalogo[$id] = $nombre;

        return (string) $id;
    }

    private function cortarCiclos(array &$supervisores): void
    {
        $procesados = [];
        foreach (array_keys($supervisores) as $id) {
            $camino = [];
            $actual = $id;
            while ($actual !== null && ! isset($procesados[$actual])) {
                if (isset($camino[$actual])) {
                    $supervisores[$actual] = null;
                    break;
                }

                $camino[$actual] = true;
                $actual = $supervisores[$actual];
            }

            $procesados += $camino;
        }
    }
}
