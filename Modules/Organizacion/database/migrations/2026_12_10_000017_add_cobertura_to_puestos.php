<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $postgres = DB::getDriverName() === 'pgsql';
        if ($postgres) {
            DB::statement('ALTER TABLE puestos DROP CONSTRAINT puestos_superior_empresa_foreign');
        }
        DB::statement('DROP INDEX puestos_identificacion_unique');
        Schema::table('puestos', function (Blueprint $table): void {
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->string('cobertura', 12)->default('empresa');
        });
        DB::statement('CREATE UNIQUE INDEX puestos_identificacion_unique
            ON puestos (COALESCE(empresa_id, 0), COALESCE(sede_id, 0), lower(nombre))');
        if ($postgres) {
            DB::statement("ALTER TABLE puestos ADD CONSTRAINT puestos_cobertura_valida CHECK (
                cobertura IN ('empresa', 'empresas', 'grupo')
                AND (cobertura <> 'empresa' OR empresa_id IS NOT NULL)
                AND (sede_id IS NULL OR empresa_id IS NOT NULL)
            )");
        }
        Schema::create('puesto_empresa', function (Blueprint $table): void {
            $table->foreignId('puesto_id')->constrained('puestos')->cascadeOnDelete();
            $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
            $table->primary(['puesto_id', 'empresa_id']);
            $table->index('empresa_id');
        });
        Schema::create('puesto_sede', function (Blueprint $table) use ($postgres): void {
            $table->unsignedBigInteger('puesto_id');
            $table->unsignedBigInteger('empresa_id');
            $table->foreignId('sede_id')->constrained('sedes')->restrictOnDelete();
            $table->primary(['puesto_id', 'sede_id']);
            $table->index(['puesto_id', 'empresa_id']);
            $table->index('sede_id');
            $table->foreign(['puesto_id', 'empresa_id'])->references(['puesto_id', 'empresa_id'])
                ->on('puesto_empresa')->cascadeOnDelete();
            if ($postgres) {
                $table->foreign(['empresa_id', 'sede_id'])->references(['empresa_id', 'id'])
                    ->on('sedes')->restrictOnUpdate()->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (DB::table('puestos')->where('cobertura', '<>', 'empresa')->exists() || DB::table('puesto_empresa')->exists()) {
            throw new RuntimeException('Restablece la cobertura original antes de revertir esta migración.');
        }

        Schema::dropIfExists('puesto_sede');
        Schema::dropIfExists('puesto_empresa');
        DB::statement('DROP INDEX puestos_identificacion_unique');
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE puestos DROP CONSTRAINT puestos_cobertura_valida');
        }
        Schema::table('puestos', function (Blueprint $table): void {
            $table->unsignedBigInteger('empresa_id')->nullable(false)->change();
            $table->dropColumn('cobertura');
        });
        DB::statement('CREATE UNIQUE INDEX puestos_identificacion_unique
            ON puestos (empresa_id, COALESCE(sede_id, 0), lower(nombre))');
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE puestos ADD CONSTRAINT puestos_superior_empresa_foreign
                FOREIGN KEY (empresa_id, puesto_superior_id) REFERENCES puestos (empresa_id, id) ON UPDATE RESTRICT ON DELETE RESTRICT');
        }
    }
};
