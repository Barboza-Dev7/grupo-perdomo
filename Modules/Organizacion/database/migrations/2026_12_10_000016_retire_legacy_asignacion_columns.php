<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CAMPOS = ['empresa_id', 'sede_id', 'cargo_id', 'supervisor_asignacion_id'];

    public function up(): void
    {
        $this->verificarTrazabilidad();

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE asignaciones
                DROP CONSTRAINT asignaciones_sede_empresa_foreign,
                DROP CONSTRAINT asignaciones_supervisor_empresa_foreign,
                DROP CONSTRAINT asignaciones_empresa_id_unique,
                DROP COLUMN empresa_id,
                DROP COLUMN sede_id,
                DROP COLUMN cargo_id,
                DROP COLUMN supervisor_asignacion_id');

            return;
        }

        $triggers = DB::table('sqlite_master')->where('type', 'trigger')
            ->whereIn('name', ['asignaciones_puestos_insert', 'asignaciones_puestos_update'])->pluck('sql', 'name');
        foreach ($triggers as $nombre => $sql) {
            DB::statement("DROP TRIGGER {$nombre}");
        }
        Schema::table('asignaciones', function (Blueprint $table): void {
            foreach (self::CAMPOS as $campo) {
                $table->dropForeign([$campo]);
            }
            $table->dropIndex(['empresa_id', 'activo', 'fecha_inicio']);
            $table->dropIndex(['supervisor_asignacion_id']);
            $table->dropColumn(self::CAMPOS);
        });
        foreach ($triggers as $sql) {
            DB::unprepared($sql);
        }
    }

    private function verificarTrazabilidad(): void
    {
        DB::table('asignaciones')->whereNotNull('empresa_id')
            ->select(['id', 'puesto_id', ...self::CAMPOS])->chunkById(200, function ($asignaciones): void {
                $eventos = DB::table('puesto_eventos')->where('tipo', 'migrado')
                    ->whereIn('puesto_id', $asignaciones->pluck('puesto_id'))->pluck('datos', 'puesto_id');

                foreach ($asignaciones as $asignacion) {
                    $evento = json_decode($eventos[$asignacion->puesto_id] ?? '{}', true, flags: JSON_THROW_ON_ERROR);
                    $origen = $evento['origen'] ?? [];
                    foreach (['id', ...self::CAMPOS] as $campo) {
                        if (! array_key_exists($campo, $origen) || (string) $asignacion->{$campo} !== (string) $origen[$campo]) {
                            throw new RuntimeException("No se puede retirar el origen de la asignación {$asignacion->id}: falta una copia de su historial.");
                        }
                    }
                }
            });
    }

    public function down(): void
    {
        throw new RuntimeException('Las ocupaciones usan puestos. Utiliza el respaldo previo para restaurar la estructura anterior.');
    }
};
