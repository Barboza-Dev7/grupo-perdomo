<?php

namespace Modules\Organizacion\Support;

use Illuminate\Support\Collection;
use Modules\Organizacion\Models\Puesto;

final class SupervisorResolver
{
    private Collection $puestos;

    public function cargar(): self
    {
        $fecha = FechaOperativa::hoy()->toDateString();
        $this->puestos = Puesto::query()
            ->with([
                'empresa', 'sede', 'empresasCobertura', 'sedesCobertura',
                'cargo.area', 'cargo.departamento',
                'asignaciones' => fn ($query) => $query->vigentesConEmpleadoActivo($fecha)->with('empleado')->orderBy('id'),
            ])->orderBy('id')->get()->keyBy('id');

        return $this;
    }

    public function puestos(): Collection
    {
        return $this->puestos;
    }

    public function resolver(Puesto $puesto, ?int $empleadoId = null): array
    {
        $superior = $this->puestos->get($puesto->puesto_superior_id);
        $actual = $superior;
        $visitados = [$puesto->id => true];
        $nivel = 1;

        while ($actual !== null && ! isset($visitados[$actual->id])) {
            $visitados[$actual->id] = true;
            $ocupacion = $actual->activo ? $actual->asignaciones->first() : null;
            if ($ocupacion && $ocupacion->empleado_id !== $empleadoId) {
                return [
                    'superior' => $superior, 'puesto' => $actual, 'empleado' => $ocupacion->empleado,
                    'asignacion' => $ocupacion, 'provisional' => $nivel > 1, 'nivel' => $nivel,
                ];
            }

            $actual = $this->puestos->get($actual->puesto_superior_id);
            $nivel++;
        }

        return ['superior' => $superior, 'puesto' => null, 'empleado' => null, 'asignacion' => null, 'provisional' => false, 'nivel' => null];
    }

    public function subordinados(Puesto $puesto): array
    {
        $porSuperior = $this->puestos->groupBy('puesto_superior_id');
        $directos = $porSuperior->get($puesto->id, collect());
        $visitados = [$puesto->id => true];
        $todos = [];
        $pendientes = $directos->values()->all();
        while ($actual = array_pop($pendientes)) {
            if (isset($visitados[$actual->id])) {
                continue;
            }
            $visitados[$actual->id] = true;
            $todos[] = $actual;
            foreach ($porSuperior->get($actual->id, []) as $hijo) {
                $pendientes[] = $hijo;
            }
        }

        return ['directos' => $directos, 'todos' => collect($todos)];
    }
}
