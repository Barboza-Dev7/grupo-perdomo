<?php

namespace Modules\Organizacion\Support;

final class Organigrama
{
    public function __construct(private readonly CoberturaPuesto $cobertura) {}

    public function construir(SupervisorResolver $resolver): array
    {
        $puestos = $resolver->puestos();
        $superiores = $puestos->map(fn ($puesto) => $puestos->has($puesto->puesto_superior_id)
            ? $puesto->puesto_superior_id : null)->all();
        $this->cortarCiclos($superiores);

        $catalogos = array_fill_keys(['empresa', 'sede', 'marca', 'area', 'departamento', 'cargo'], []);
        $catalogos['ocupacion'] = ['ocupado' => 'Ocupado', 'vacante' => 'Vacante', 'inactivo' => 'Inactivo'];
        $ubicaciones = $this->cobertura->catalogos(incluirMarcas: true);
        $catalogos['empresa'] = $ubicaciones['empresas'];
        $catalogos['sede'] = $ubicaciones['sedes']->pluck('nombre', 'id')->all();
        $catalogos['sedeEmpresa'] = $ubicaciones['sedes']->mapWithKeys(fn ($sede) => [$sede->id => (string) $sede->empresa_id])->all();
        $catalogos['marcasPorSede'] = [];
        foreach ($ubicaciones['sedes'] as $sede) {
            $catalogos['marcasPorSede'][$sede->id] = [];
            foreach ($sede->marcas as $marca) {
                $catalogos['marcasPorSede'][$sede->id][] = $this->registrar($catalogos['marca'], $marca->id, $marca->nombre);
            }
        }

        $nodos = [];
        foreach ($puestos as $id => $puesto) {
            $cargo = $puesto->cargo;
            $ocupante = $puesto->activo ? $puesto->asignaciones->first()?->empleado : null;
            $supervision = $resolver->resolver($puesto, $ocupante?->id);
            $alcance = $this->cobertura->ubicaciones($puesto, $ubicaciones);

            $nodos[] = [
                'id' => (string) $id,
                'superior' => $superiores[$id] !== null ? (string) $superiores[$id] : null,
                'nombre' => $puesto->nombre,
                'perfil' => route('organizacion.puestos.show', $puesto),
                'ocupante' => $ocupante?->nombreCompleto(),
                'foto' => $ocupante?->fotoUrl(),
                'perfilOcupante' => $ocupante ? route('organizacion.empleados.show', $ocupante) : null,
                'ocupacion' => ! $puesto->activo ? 'inactivo' : ($ocupante ? 'ocupado' : 'vacante'),
                'supervision' => $supervision['provisional'] ? $supervision['empleado']->nombreCompleto() : null,
                'empresa' => $puesto->empresa_id ? (string) $puesto->empresa_id : null,
                'sede' => $puesto->sede ? (string) $puesto->sede_id : null,
                'cobertura' => $puesto->etiquetaCobertura(),
                'empresas' => $alcance['empresas'],
                'sedes' => $alcance['sedes'],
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

    private function cortarCiclos(array &$superiores): void
    {
        $procesados = [];
        foreach (array_keys($superiores) as $id) {
            $camino = [];
            $actual = $id;
            while ($actual !== null && ! isset($procesados[$actual])) {
                if (isset($camino[$actual])) {
                    $superiores[$actual] = null;
                    break;
                }

                $camino[$actual] = true;
                $actual = $superiores[$actual];
            }

            $procesados += $camino;
        }
    }
}
