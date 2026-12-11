<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $asignaciones = DB::table('asignaciones as a')->join('cargos as c', 'c.id', '=', 'a.cargo_id')
            ->whereNull('a.puesto_id')->orderBy('a.id')
            ->get(['a.id', 'a.empresa_id', 'a.sede_id', 'a.cargo_id', 'a.supervisor_asignacion_id', 'c.nombre']);

        $superiores = $asignaciones->pluck('supervisor_asignacion_id', 'id')->all();
        $procesados = [];
        foreach ($superiores as $id => $superior) {
            $camino = [];
            while ($id !== null && ! isset($procesados[$id])) {
                if (isset($camino[$id]) || ! array_key_exists($id, $superiores)) {
                    throw new RuntimeException("Jerarquía de origen inconsistente en la asignación {$id}. Revisa el origen antes de migrar.");
                }
                $camino[$id] = true;
                $id = $superiores[$id];
            }
            $procesados += $camino;
        }

        $puestos = [];
        $nombres = [];
        $ahora = now();
        foreach ($asignaciones as $origen) {
            $ambito = "{$origen->empresa_id}:{$origen->sede_id}";
            $nombre = $origen->nombre;
            for ($numero = 2; isset($nombres[$ambito][mb_strtolower($nombre)]); $numero++) {
                $nombre = "{$origen->nombre} {$numero}";
            }
            $nombres[$ambito][mb_strtolower($nombre)] = true;

            // Cada asignación antigua obtiene su propia plaza. Una consolidación histórica requiere revisión humana.
            $puestos[$origen->id] = DB::table('puestos')->insertGetId([
                'empresa_id' => $origen->empresa_id, 'sede_id' => $origen->sede_id, 'cargo_id' => $origen->cargo_id,
                'nombre' => $nombre, 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
        }

        foreach ($asignaciones as $origen) {
            $puesto = $puestos[$origen->id];
            $superior = $puestos[$origen->supervisor_asignacion_id] ?? null;
            DB::table('puestos')->where('id', $puesto)->update(['puesto_superior_id' => $superior]);
            DB::table('asignaciones')->where('id', $origen->id)->update(['puesto_id' => $puesto]);
            DB::table('puesto_eventos')->insert([
                'puesto_id' => $puesto, 'tipo' => 'migrado', 'created_at' => $ahora,
                'datos' => json_encode(['origen' => $origen, 'puesto_superior_id' => $superior], JSON_THROW_ON_ERROR),
            ]);
        }

        if (DB::table('asignaciones')->whereNull('puesto_id')->exists()) {
            throw new RuntimeException('No se pudo vincular cada asignación con un puesto.');
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE asignaciones ALTER COLUMN puesto_id SET NOT NULL,
                ALTER COLUMN empresa_id DROP NOT NULL, ALTER COLUMN cargo_id DROP NOT NULL,
                DROP CONSTRAINT asignaciones_periodo_excl,
                ADD CONSTRAINT asignaciones_temporales_con_fin CHECK (NOT temporal OR fecha_fin IS NOT NULL)');
            DB::statement("ALTER TABLE asignaciones ADD CONSTRAINT asignaciones_puesto_periodo_excl EXCLUDE USING gist (
                numrange(puesto_id, puesto_id, '[]') WITH &&, daterange(fecha_inicio, fecha_fin, '[]') WITH &&
            ) WHERE (activo)");
            DB::statement("ALTER TABLE asignaciones ADD CONSTRAINT asignaciones_principal_periodo_excl EXCLUDE USING gist (
                numrange(empleado_id, empleado_id, '[]') WITH &&, daterange(fecha_inicio, fecha_fin, '[]') WITH &&
            ) WHERE (activo AND principal)");

            return;
        }

        DB::statement('DROP TRIGGER IF EXISTS asignaciones_periodo_insert');
        DB::statement('DROP TRIGGER IF EXISTS asignaciones_periodo_update');
        Schema::table('asignaciones', function (Blueprint $table): void {
            $table->unsignedBigInteger('empresa_id')->nullable()->change();
            $table->unsignedBigInteger('cargo_id')->nullable()->change();
            $table->unsignedBigInteger('puesto_id')->change();
        });
        foreach (['insert', 'update'] as $accion) {
            DB::unprepared("CREATE TRIGGER puestos_estructura_{$accion} BEFORE {$accion} ON puestos FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'puestos_superior_distinto') WHERE NEW.puesto_superior_id = NEW.id;
                    SELECT RAISE(ABORT, 'puestos_sede_empresa_foreign') WHERE EXISTS (
                        SELECT 1 FROM sedes WHERE id = NEW.sede_id AND empresa_id <> NEW.empresa_id
                    );
                    SELECT RAISE(ABORT, 'puestos_superior_empresa_foreign') WHERE EXISTS (
                        SELECT 1 FROM puestos WHERE (id = NEW.puesto_superior_id OR puesto_superior_id = NEW.id)
                            AND empresa_id <> NEW.empresa_id
                    );
                END");
            DB::unprepared("CREATE TRIGGER asignaciones_puestos_{$accion} BEFORE {$accion} ON asignaciones FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'asignaciones_puesto_required') WHERE NEW.puesto_id IS NULL;
                    SELECT RAISE(ABORT, 'asignaciones_fechas_validas') WHERE date(NEW.fecha_fin) < date(NEW.fecha_inicio);
                    SELECT RAISE(ABORT, 'asignaciones_temporales_con_fin') WHERE NEW.temporal AND NEW.fecha_fin IS NULL;
                    SELECT RAISE(ABORT, 'asignaciones_puesto_periodo_excl') WHERE NEW.activo AND EXISTS (
                        SELECT 1 FROM asignaciones a WHERE a.id IS NOT NEW.id AND a.activo AND a.puesto_id = NEW.puesto_id
                            AND (a.fecha_fin IS NULL OR date(a.fecha_fin) >= date(NEW.fecha_inicio))
                            AND (NEW.fecha_fin IS NULL OR date(a.fecha_inicio) <= date(NEW.fecha_fin))
                    );
                    SELECT RAISE(ABORT, 'asignaciones_principal_periodo_excl') WHERE NEW.activo AND NEW.principal AND EXISTS (
                        SELECT 1 FROM asignaciones a WHERE a.id IS NOT NEW.id AND a.activo AND a.principal AND a.empleado_id = NEW.empleado_id
                            AND (a.fecha_fin IS NULL OR date(a.fecha_fin) >= date(NEW.fecha_inicio))
                            AND (NEW.fecha_fin IS NULL OR date(a.fecha_inicio) <= date(NEW.fecha_fin))
                    );
                END");
        }

        DB::unprepared("CREATE TRIGGER puestos_sede_empresa_update BEFORE UPDATE OF empresa_id ON sedes FOR EACH ROW
            WHEN OLD.empresa_id <> NEW.empresa_id
            BEGIN
                SELECT RAISE(ABORT, 'puestos_sede_empresa_foreign') WHERE EXISTS (
                    SELECT 1 FROM puestos WHERE sede_id = NEW.id AND empresa_id <> NEW.empresa_id
                );
            END");
    }

    public function down(): void
    {
        throw new RuntimeException('La conversión conserva los datos de origen. Restaura una copia previa si necesitas volver a la estructura anterior.');
    }
};
