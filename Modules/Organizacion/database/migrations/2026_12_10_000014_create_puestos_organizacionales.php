<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('puestos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
            $table->foreignId('sede_id')->nullable()->constrained('sedes')->restrictOnDelete();
            $table->foreignId('cargo_id')->constrained('cargos')->restrictOnDelete();
            $table->foreignId('puesto_superior_id')->nullable()->constrained('puestos')->restrictOnDelete();
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index('empresa_id');
            $table->index('sede_id');
            $table->index('cargo_id');
            $table->index('puesto_superior_id');
        });

        DB::statement('CREATE UNIQUE INDEX puestos_identificacion_unique
            ON puestos (empresa_id, COALESCE(sede_id, 0), lower(nombre))');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE puestos ADD CONSTRAINT puestos_superior_distinto CHECK (puesto_superior_id IS NULL OR puesto_superior_id <> id)');
            DB::statement('ALTER TABLE puestos ADD CONSTRAINT puestos_empresa_id_unique UNIQUE (empresa_id, id)');
            DB::statement('ALTER TABLE puestos ADD CONSTRAINT puestos_sede_empresa_foreign
                FOREIGN KEY (empresa_id, sede_id) REFERENCES sedes (empresa_id, id) ON UPDATE RESTRICT ON DELETE RESTRICT');
            DB::statement('ALTER TABLE puestos ADD CONSTRAINT puestos_superior_empresa_foreign
                FOREIGN KEY (empresa_id, puesto_superior_id) REFERENCES puestos (empresa_id, id) ON UPDATE RESTRICT ON DELETE RESTRICT');
        }

        Schema::create('puesto_eventos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('puesto_id')->constrained('puestos')->restrictOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 40);
            $table->json('datos');
            $table->timestamp('created_at');
            $table->index(['puesto_id', 'created_at']);
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS sedes_empresa_update');
        }

        Schema::table('asignaciones', function (Blueprint $table): void {
            $table->foreignId('puesto_id')->nullable()->constrained('puestos')->restrictOnDelete();
            $table->boolean('principal')->default(false);
            $table->boolean('temporal')->default(false);
            $table->index(['puesto_id', 'activo', 'fecha_inicio']);
        });
    }

    public function down(): void
    {
        Schema::table('asignaciones', function (Blueprint $table): void {
            $table->dropForeign(['puesto_id']);
            $table->dropIndex(['puesto_id', 'activo', 'fecha_inicio']);
            $table->dropColumn(['puesto_id', 'principal', 'temporal']);
        });
        Schema::dropIfExists('puesto_eventos');
        Schema::dropIfExists('puestos');
    }
};
