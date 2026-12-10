<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asignaciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->restrictOnDelete();
            $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
            $table->foreignId('sede_id')->nullable()->constrained('sedes')->restrictOnDelete();
            $table->foreignId('cargo_id')->constrained('cargos')->restrictOnDelete();
            $table->foreignId('supervisor_asignacion_id')->nullable()->constrained('asignaciones')->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['empleado_id', 'activo', 'fecha_inicio']);
            $table->index(['empresa_id', 'activo', 'fecha_inicio']);
            $table->index('supervisor_asignacion_id');
        });

        DB::statement('CREATE UNIQUE INDEX asignaciones_activas_unique
            ON asignaciones (empleado_id, empresa_id, COALESCE(sede_id, 0), cargo_id)
            WHERE activo');
    }

    public function down(): void
    {
        Schema::dropIfExists('asignaciones');
    }
};
