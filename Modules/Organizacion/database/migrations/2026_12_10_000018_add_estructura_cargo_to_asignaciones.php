<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asignaciones', function (Blueprint $table): void {
            $table->json('estructura_cargo')->nullable();
        });

        // Los nombres anteriores a esta migración no se guardaban en la asignación.
        DB::table('asignaciones')
            ->join('puestos', 'puestos.id', '=', 'asignaciones.puesto_id')
            ->join('cargos', 'cargos.id', '=', 'puestos.cargo_id')
            ->join('areas', 'areas.id', '=', 'cargos.area_id')
            ->leftJoin('departamentos', 'departamentos.id', '=', 'cargos.departamento_id')
            ->select('asignaciones.id', 'cargos.nombre as cargo', 'areas.nombre as area', 'departamentos.nombre as departamento')
            ->chunkById(200, function ($asignaciones): void {
                foreach ($asignaciones as $asignacion) {
                    DB::table('asignaciones')->where('id', $asignacion->id)->update([
                        'estructura_cargo' => json_encode([
                            'cargo' => $asignacion->cargo,
                            'area' => $asignacion->area,
                            'departamento' => $asignacion->departamento,
                            'origen' => 'catalogo_al_migrar',
                        ], JSON_THROW_ON_ERROR),
                    ]);
                }
            }, 'asignaciones.id', 'id');
    }

    public function down(): void
    {
        Schema::table('asignaciones', function (Blueprint $table): void {
            $table->dropColumn('estructura_cargo');
        });
    }
};
