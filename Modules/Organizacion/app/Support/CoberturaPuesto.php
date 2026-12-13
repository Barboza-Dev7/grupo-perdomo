<?php

namespace Modules\Organizacion\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Models\Sede;

final class CoberturaPuesto
{
    /**
     * Cada empresa se asocia con todas sus sedes (null) o con una lista de sedes.
     * La cobertura de grupo se representa con null.
     */
    public function mapa(Puesto $puesto): ?array
    {
        if ($puesto->cobertura === 'grupo') {
            return null;
        }
        if ($puesto->empresasCobertura->isEmpty()) {
            return [$puesto->empresa_id => $puesto->sede_id ? [$puesto->sede_id] : null];
        }

        $sedes = $puesto->sedesCobertura->groupBy('pivot.empresa_id');

        return $puesto->empresasCobertura->mapWithKeys(fn (Empresa $empresa) => [
            $empresa->id => $sedes->get($empresa->id)?->modelKeys(),
        ])->all();
    }

    public function preparar(array $datos): array
    {
        if ($datos['cobertura'] === 'grupo') {
            return [];
        }

        $base = (int) $datos['empresa_id'];
        $empresas = $datos['cobertura'] === 'empresa' ? [$base] : array_map('intval', $datos['empresas_cobertura'] ?? []);
        if ($datos['cobertura'] === 'empresas' && count($empresas) < 2) {
            throw ValidationException::withMessages(['empresas_cobertura' => 'Selecciona al menos dos empresas.']);
        }
        if ($base && ! in_array($base, $empresas, true)) {
            throw ValidationException::withMessages(['empresa_id' => 'La empresa base debe estar incluida en la cobertura.']);
        }
        if (Empresa::query()->whereKey($empresas)->when($datos['activo'], fn ($q) => $q->where('activa', true))->count() !== count($empresas)) {
            throw ValidationException::withMessages(['empresas_cobertura' => 'Selecciona empresas válidas y activas.']);
        }

        $ids = $datos['sedes_cobertura'] ?? [];
        if ($datos['cobertura'] === 'empresa' && $datos['sede_id'] && ! ($datos['toda_empresa'] ?? false)) {
            $ids = array_values(array_unique([...$ids, $datos['sede_id']]));
        }
        if ($datos['cobertura'] === 'empresa' && ($datos['toda_empresa'] ?? false)) {
            $ids = [];
        }
        $sedes = Sede::query()->whereKey($ids)->whereIn('empresa_id', $empresas)
            ->when($datos['activo'], fn ($q) => $q->where('activo', true))->get(['id', 'empresa_id']);
        if ($sedes->count() !== count($ids)) {
            throw ValidationException::withMessages(['sedes_cobertura' => 'Las sedes deben estar activas y pertenecer a las empresas seleccionadas.']);
        }

        $mapa = array_fill_keys($empresas, null);
        foreach ($sedes as $sede) {
            $mapa[$sede->empresa_id][] = $sede->id;
        }
        if ($datos['sede_id'] && is_array($mapa[$base] ?? null) && ! in_array((int) $datos['sede_id'], $mapa[$base], true)) {
            throw ValidationException::withMessages(['sede_id' => 'Incluye la sede base en la cobertura de su empresa.']);
        }

        return $mapa;
    }

    public function catalogos(bool $incluirMarcas = false): array
    {
        $sedes = Sede::query()->when($incluirMarcas, fn ($query) => $query
            ->with(['marcas' => fn ($q) => $q->where('marcas.activo', true)->where('sede_marca.activo', true)]))
            ->orderBy('nombre')->get(['id', 'empresa_id', 'nombre']);

        return [
            'empresas' => Empresa::query()->orderBy('razon_social')->pluck('razon_social', 'id')->all(),
            'sedes' => $sedes->keyBy('id'),
            'sedesPorEmpresa' => $sedes->groupBy('empresa_id'),
        ];
    }

    public function ubicaciones(Puesto $puesto, array $catalogos): array
    {
        $mapa = $this->mapa($puesto);
        $empresas = $mapa === null ? array_keys($catalogos['empresas']) : array_keys($mapa);
        $sedes = $mapa === null ? $catalogos['sedes']->modelKeys() : [];
        foreach ($mapa ?? [] as $empresa => $especificas) {
            $sedes = array_merge($sedes, $especificas ?? $catalogos['sedesPorEmpresa']->get($empresa)?->modelKeys() ?? []);
        }

        return ['empresas' => array_map('strval', $empresas), 'sedes' => array_values(array_map('strval', $sedes))];
    }

    public function interseccion(?array $aprobado, ?array $actual): ?array
    {
        if ($aprobado === null || $actual === null) {
            return $aprobado ?? $actual;
        }

        $resultado = [];
        foreach (array_intersect_key($aprobado, $actual) as $empresa => $sedes) {
            $vigentes = $actual[$empresa];
            $comunes = $sedes === null || $vigentes === null
                ? ($sedes ?? $vigentes)
                : array_values(array_intersect($sedes, $vigentes));
            if ($comunes !== []) {
                $resultado[$empresa] = $comunes;
            }
        }

        return $resultado;
    }

    public function contiene(?array $superior, ?array $subordinado): bool
    {
        if ($superior === null) {
            return true;
        }
        if ($subordinado === null) {
            return false;
        }
        foreach ($subordinado as $empresa => $sedes) {
            if (! array_key_exists($empresa, $superior)) {
                return false;
            }
            $alcance = $superior[$empresa];
            if ($alcance !== null && ($sedes === null || array_diff($sedes, $alcance) !== [])) {
                return false;
            }
        }

        return true;
    }

    public function guardar(Puesto $puesto, array $mapa): void
    {
        DB::table('puesto_sede')->where('puesto_id', $puesto->id)->delete();
        $puesto->empresasCobertura()->sync(array_keys($mapa));
        $filas = [];
        foreach ($mapa as $empresa => $sedes) {
            foreach ($sedes ?? [] as $sede) {
                $filas[] = ['puesto_id' => $puesto->id, 'empresa_id' => $empresa, 'sede_id' => $sede];
            }
        }
        if ($filas !== []) {
            DB::table('puesto_sede')->insert($filas);
        }
    }
}
