<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->protegerEnSqlite();
            DB::statement('DROP INDEX asignaciones_activas_unique');

            return;
        }

        Schema::table('sedes', function (Blueprint $table): void {
            $table->unique(['empresa_id', 'id'], 'sedes_empresa_id_unique');
        });

        Schema::table('asignaciones', function (Blueprint $table): void {
            $table->unique(['empresa_id', 'id'], 'asignaciones_empresa_id_unique');
        });

        Schema::table('asignaciones', function (Blueprint $table): void {
            $table->index('sede_id');
            $table->foreign(['empresa_id', 'sede_id'], 'asignaciones_sede_empresa_foreign')
                ->references(['empresa_id', 'id'])->on('sedes')->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['empresa_id', 'supervisor_asignacion_id'], 'asignaciones_supervisor_empresa_foreign')
                ->references(['empresa_id', 'id'])->on('asignaciones')->restrictOnUpdate()->restrictOnDelete();
        });

        DB::statement('ALTER TABLE asignaciones ADD CONSTRAINT asignaciones_fechas_validas
            CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)');

        // Los rangos numéricos de un solo punto comparan las claves sin extensiones de PostgreSQL.
        DB::statement("ALTER TABLE asignaciones ADD CONSTRAINT asignaciones_periodo_excl
            EXCLUDE USING gist (
                numrange(empleado_id, empleado_id, '[]') WITH &&,
                numrange(empresa_id, empresa_id, '[]') WITH &&,
                numrange(COALESCE(sede_id, 0), COALESCE(sede_id, 0), '[]') WITH &&,
                numrange(cargo_id, cargo_id, '[]') WITH &&,
                daterange(fecha_inicio, fecha_fin, '[]') WITH &&
            ) WHERE (activo)");

        DB::statement('DROP INDEX asignaciones_activas_unique');
    }

    public function down(): void
    {
        DB::statement('CREATE UNIQUE INDEX asignaciones_activas_unique
            ON asignaciones (empleado_id, empresa_id, COALESCE(sede_id, 0), cargo_id) WHERE activo');

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER asignaciones_periodo_insert');
            DB::statement('DROP TRIGGER asignaciones_periodo_update');
            DB::statement('DROP TRIGGER sedes_empresa_update');

            return;
        }

        DB::statement('ALTER TABLE asignaciones DROP CONSTRAINT asignaciones_periodo_excl, DROP CONSTRAINT asignaciones_fechas_validas');

        Schema::table('asignaciones', function (Blueprint $table): void {
            $table->dropForeign('asignaciones_sede_empresa_foreign');
            $table->dropForeign('asignaciones_supervisor_empresa_foreign');
            $table->dropIndex(['sede_id']);
        });
        Schema::table('asignaciones', function (Blueprint $table): void {
            $table->dropUnique('asignaciones_empresa_id_unique');
        });
        Schema::table('sedes', function (Blueprint $table): void {
            $table->dropUnique('sedes_empresa_id_unique');
        });
    }

    private function protegerEnSqlite(): void
    {
        foreach (['insert', 'update'] as $evento) {
            DB::unprepared("CREATE TRIGGER asignaciones_periodo_{$evento}
                BEFORE {$evento} ON asignaciones FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'asignaciones_fechas_validas') WHERE date(NEW.fecha_fin) < date(NEW.fecha_inicio);
                    SELECT RAISE(ABORT, 'asignaciones_sede_empresa_foreign') WHERE EXISTS (
                        SELECT 1 FROM sedes WHERE id = NEW.sede_id AND empresa_id <> NEW.empresa_id
                    );
                    SELECT RAISE(ABORT, 'asignaciones_supervisor_empresa_foreign') WHERE EXISTS (
                        SELECT 1 FROM asignaciones
                        WHERE (id = NEW.supervisor_asignacion_id OR supervisor_asignacion_id = NEW.id)
                            AND empresa_id <> NEW.empresa_id
                    );
                    SELECT RAISE(ABORT, 'asignaciones_periodo_excl') WHERE NEW.activo AND EXISTS (
                        SELECT 1 FROM asignaciones AS anterior
                        WHERE anterior.activo AND anterior.id IS NOT NEW.id
                            AND anterior.empleado_id = NEW.empleado_id AND anterior.empresa_id = NEW.empresa_id
                            AND anterior.sede_id IS NEW.sede_id AND anterior.cargo_id = NEW.cargo_id
                            AND (anterior.fecha_fin IS NULL OR date(anterior.fecha_fin) >= date(NEW.fecha_inicio))
                            AND (NEW.fecha_fin IS NULL OR date(anterior.fecha_inicio) <= date(NEW.fecha_fin))
                    );
                END");
        }

        DB::unprepared("CREATE TRIGGER sedes_empresa_update
            BEFORE UPDATE OF empresa_id ON sedes FOR EACH ROW
            WHEN OLD.empresa_id <> NEW.empresa_id
            BEGIN
                SELECT RAISE(ABORT, 'asignaciones_sede_empresa_foreign') WHERE EXISTS (
                    SELECT 1 FROM asignaciones WHERE sede_id = NEW.id AND empresa_id <> NEW.empresa_id
                );
            END");
    }
};
