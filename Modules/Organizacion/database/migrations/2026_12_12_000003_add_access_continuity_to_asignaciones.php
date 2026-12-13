<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asignaciones', function (Blueprint $table): void {
            $table->foreignId('continuidad_acceso_id')->nullable()->constrained('asignaciones')->nullOnDelete();
            $table->index(['continuidad_acceso_id', 'fecha_inicio']);
        });

        DB::table('puesto_eventos')->where('tipo', 'tipo_asignacion_actualizado')
            ->select('id', 'puesto_id', 'datos')->chunkById(200, function ($eventos): void {
                foreach ($eventos as $evento) {
                    $datos = json_decode($evento->datos, true);
                    $anterior = DB::table('asignaciones')->where('id', $datos['asignacion_id'] ?? null)->first();
                    $siguiente = DB::table('asignaciones')->where('id', $datos['asignacion_nueva_id'] ?? null)->first();
                    if (! $anterior || ! $siguiente || ! $anterior->fecha_fin
                        || $anterior->empleado_id !== $siguiente->empleado_id
                        || $anterior->puesto_id !== $evento->puesto_id || $siguiente->puesto_id !== $evento->puesto_id
                        || Carbon::parse($anterior->fecha_fin)->addDay()->toDateString() !== $siguiente->fecha_inicio) {
                        continue;
                    }

                    DB::table('asignaciones')->where('id', $siguiente->id)
                        ->update(['continuidad_acceso_id' => $anterior->continuidad_acceso_id ?? $anterior->id]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('asignaciones', function (Blueprint $table): void {
            $table->dropIndex(['continuidad_acceso_id', 'fecha_inicio']);
            $table->dropConstrainedForeignId('continuidad_acceso_id');
        });
    }
};
