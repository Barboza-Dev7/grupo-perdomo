<?php

namespace Modules\Organizacion\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Organizacion\Models\Cargo;
use Modules\Organizacion\Models\Empresa;
use Modules\Organizacion\Models\Puesto;
use Modules\Organizacion\Models\Sede;

final class GuardarPuesto
{
    public function __construct(private readonly CoberturaPuesto $cobertura) {}

    public function vistaPrevia(array $datos): array
    {
        $explicita = array_key_exists('cobertura', $datos);
        $datos = $this->normalizar($datos);
        $this->validar(new Puesto, $datos, $this->prepararCobertura($datos, $explicita));

        return $this->nombres($datos);
    }

    public function __invoke(?Puesto $puesto, array $datos): array
    {
        $explicita = array_key_exists('cobertura', $datos);
        $datos = $this->normalizar($datos);
        try {
            return DB::transaction(function () use ($puesto, $datos, $explicita): array {
                // La jerarquía cruza empresas, por lo que se serializan sus escrituras.
                if (DB::getDriverName() === 'pgsql') {
                    DB::select('SELECT pg_advisory_xact_lock(?)', [74320117]);
                }
                $puesto = $puesto ? Puesto::query()->lockForUpdate()->findOrFail($puesto->id) : new Puesto;
                $mapa = $this->prepararCobertura($datos, $explicita);
                $this->validar($puesto, $datos, $mapa);

                $nombres = $puesto->exists ? [$datos['nombre']] : $this->nombres($datos);
                if ($datos['cantidad'] > 1 && $nombres !== json_decode($datos['nombres_confirmados'] ?? '[]', true)) {
                    throw ValidationException::withMessages(['cantidad' => 'Revisa y confirma la vista previa actual de los puestos.']);
                }

                unset($datos['cantidad'], $datos['nombres_confirmados'], $datos['empresas_cobertura'], $datos['sedes_cobertura'], $datos['toda_empresa']);
                if ($puesto->exists) {
                    $antes = $puesto->only(array_keys($datos)) + ['superior_nombre' => $puesto->puestoSuperior?->nombre];
                    $coberturaAnterior = $this->cobertura->mapa($puesto);
                    $puesto->fill($datos);
                    if ($puesto->isDirty() || $coberturaAnterior != $mapa) {
                        $puesto->save();
                        if ($explicita) {
                            $this->cobertura->guardar($puesto, $mapa ?? []);
                        }
                        AuditarPuesto::registrar($puesto, 'actualizado', [
                            'antes' => $antes + ['empresas_y_sedes' => $coberturaAnterior],
                            'despues' => $puesto->only(array_keys($datos)) + [
                                'superior_nombre' => $puesto->fresh()->puestoSuperior?->nombre,
                                'empresas_y_sedes' => $mapa,
                            ],
                        ]);
                    }

                    return [$puesto];
                }

                $creados = [];
                foreach ($nombres as $nombre) {
                    $nuevo = Puesto::create([...$datos, 'nombre' => $nombre]);
                    if ($explicita) {
                        $this->cobertura->guardar($nuevo, $mapa ?? []);
                    }
                    AuditarPuesto::registrar($nuevo, 'creado', $nuevo->only(array_keys($datos)) + ['empresas_y_sedes' => $mapa]);
                    $creados[] = $nuevo;
                }

                return $creados;
            }, attempts: 3);
        } catch (QueryException $exception) {
            if (! str_contains($exception->getMessage(), 'puestos_identificacion_unique')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['nombre' => 'Ya existe un puesto con ese nombre en la empresa y sede seleccionadas.']);
        }
    }

    private function normalizar(array $datos): array
    {
        $datos += ['cobertura' => 'empresa', 'empresa_id' => null, 'sede_id' => null, 'puesto_superior_id' => null, 'descripcion' => null, 'cantidad' => 1];
        $datos['nombre'] = str($datos['nombre'])->squish()->toString();
        $datos['cantidad'] = (int) $datos['cantidad'];

        return $datos;
    }

    private function prepararCobertura(array $datos, bool $explicita): ?array
    {
        if ($datos['cobertura'] === 'grupo') {
            return null;
        }

        return $explicita ? $this->cobertura->preparar($datos) : [
            (int) $datos['empresa_id'] => $datos['sede_id'] ? [(int) $datos['sede_id']] : null,
        ];
    }

    private function validar(Puesto $puesto, array $datos, ?array $mapa): void
    {
        $cambiaAmbito = $puesto->exists && (
            (int) $puesto->empresa_id !== (int) $datos['empresa_id']
            || (int) $puesto->sede_id !== (int) $datos['sede_id']
            || (int) $puesto->cargo_id !== (int) $datos['cargo_id']
        );
        if ($cambiaAmbito && ($puesto->asignaciones()->exists() || $puesto->puestosSubordinados()->exists())) {
            throw ValidationException::withMessages(['empresa_id' => 'Este puesto tiene historial o puestos a cargo. Crea una plaza para la nueva estructura.']);
        }

        if ($puesto->exists && $puesto->activo && ! (bool) $datos['activo']) {
            if ($puesto->asignaciones()->coincidenPeriodo(FechaOperativa::hoy()->toDateString())->exists()
                || $puesto->puestosSubordinados()->where('activo', true)->exists()) {
                throw ValidationException::withMessages(['activo' => 'Finaliza o anula las ocupaciones y reorganiza los puestos subordinados activos antes de desactivar esta plaza.']);
            }
        }

        $validarCatalogo = ! $puesto->exists || $cambiaAmbito || (bool) $datos['activo'];
        $errores = [];
        if ($datos['nombre'] === '') {
            $errores['nombre'] = 'Ingresa el nombre del puesto.';
        }
        if ($datos['empresa_id'] !== null
            && ! Empresa::query()->whereKey($datos['empresa_id'])->where('activa', true)->exists()
            && $validarCatalogo) {
            $errores['empresa_id'] = 'Selecciona una empresa activa.';
        }
        $cargo = Cargo::query()->find($datos['cargo_id']);
        if ($validarCatalogo && ! Cargo::query()->habilitados()->whereKey($datos['cargo_id'])->exists()) {
            $errores['cargo_id'] = 'Selecciona un cargo activo de un área y departamento habilitados.';
        } elseif ($cargo === null) {
            $errores['cargo_id'] = 'El cargo seleccionado no existe.';
        }

        if ($datos['sede_id'] !== null) {
            $sede = Sede::query()->where('empresa_id', $datos['empresa_id'])->find($datos['sede_id']);
            if ($sede === null || ($validarCatalogo && ! $sede->activo)) {
                $errores['sede_id'] = 'Selecciona una sede válida de la empresa indicada.';
            } elseif ($validarCatalogo && $cargo && ! $sede->areas()->whereKey($cargo->area_id)->wherePivot('activo', true)->exists()) {
                $errores['cargo_id'] = 'El área del cargo debe estar habilitada en la sede.';
            }
        }

        if ($datos['puesto_superior_id'] !== null && ! $this->superiorValido($puesto, $datos, $mapa)) {
            $errores['puesto_superior_id'] = 'El puesto superior debe cubrir todas las empresas y sedes del puesto, sin generar un ciclo.';
        }
        $cambioCobertura = $puesto->exists && $this->cobertura->mapa($puesto) != $mapa;
        if ($cambioCobertura) {
            foreach ($puesto->puestosSubordinados()->with(['empresasCobertura', 'sedesCobertura'])->get() as $subordinado) {
                if (! $this->cobertura->contiene($mapa, $this->cobertura->mapa($subordinado))) {
                    $errores['cobertura'] = 'Reasigna primero los puestos subordinados que quedarían fuera de esta cobertura.';
                    break;
                }
            }
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }
    }

    private function superiorValido(Puesto $puesto, array $datos, ?array $mapa): bool
    {
        $id = (int) $datos['puesto_superior_id'];
        $superior = Puesto::query()->with(['empresasCobertura', 'sedesCobertura'])->find($id);
        if ($superior === null || ((int) $puesto->puesto_superior_id !== $id && ! $superior->activo)
            || ! $this->cobertura->contiene($this->cobertura->mapa($superior), $mapa)) {
            return false;
        }

        $estructura = Puesto::query()->pluck('puesto_superior_id', 'id');
        $visitados = $puesto->exists ? [$puesto->id => true] : [];
        while ($id !== null) {
            if (isset($visitados[$id]) || ! $estructura->has($id)) {
                return false;
            }
            $visitados[$id] = true;
            $id = $estructura[$id];
        }

        return true;
    }

    private function nombres(array $datos): array
    {
        if ($datos['cantidad'] === 1) {
            return [$datos['nombre']];
        }

        $base = $datos['nombre'];
        if (mb_strlen($base) > 145) {
            throw ValidationException::withMessages(['nombre' => 'Usa un nombre base de hasta 145 caracteres para las plazas numeradas.']);
        }

        $existentes = Puesto::query()->where('empresa_id', $datos['empresa_id'])->where('sede_id', $datos['sede_id'])
            ->pluck('nombre')->map(fn ($nombre) => mb_strtolower($nombre))->flip();
        $nombres = [];
        for ($numero = 1; count($nombres) < $datos['cantidad']; $numero++) {
            $nombre = sprintf('%s %02d', $base, $numero);
            if (! $existentes->has(mb_strtolower($nombre))) {
                $nombres[] = $nombre;
            }
        }

        return $nombres;
    }
}
