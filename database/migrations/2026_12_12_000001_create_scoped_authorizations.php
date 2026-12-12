<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $t) {
            $t->string('nombre', 150)->nullable();
            $t->text('descripcion')->nullable();
            $t->boolean('activo')->default(true);
            $t->unsignedInteger('revision')->default(1);
        });
        Schema::create('cargo_rol', function (Blueprint $t) {
            $t->foreignId('cargo_id')->constrained('cargos');
            $t->foreignId('role_id')->constrained('roles');
            $t->primary(['cargo_id', 'role_id']);
        });
        Schema::create('autorizaciones_acceso', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('role_id')->constrained();
            $t->foreignId('asignacion_id')->nullable()->constrained('asignaciones');
            $t->foreignId('puesto_id')->nullable()->constrained('puestos');
            $t->foreignId('cargo_id')->nullable()->constrained('cargos');
            $t->string('alcance', 20);
            $t->foreignId('empresa_id')->nullable()->constrained('empresas');
            $t->foreignId('sede_id')->nullable()->constrained('sedes');
            $t->date('inicio');
            $t->date('fin')->nullable();
            $t->foreignId('otorgada_por')->constrained('users');
            $t->timestamp('revocada_en')->nullable();
            $t->foreignId('revocada_por')->nullable()->constrained('users');
            $t->timestamps();
            $t->index(['user_id', 'revocada_en', 'inicio']);
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE autorizaciones_acceso ADD CHECK (
                (alcance = 'global' AND empresa_id IS NULL AND sede_id IS NULL) OR
                (alcance = 'empresa' AND empresa_id IS NOT NULL AND sede_id IS NULL) OR
                (alcance = 'sede' AND empresa_id IS NOT NULL AND sede_id IS NOT NULL)
            ), ADD CHECK (fin IS NULL OR fin >= inicio),
            ADD CHECK ((asignacion_id IS NULL AND puesto_id IS NULL AND cargo_id IS NULL) OR
                (asignacion_id IS NOT NULL AND puesto_id IS NOT NULL AND cargo_id IS NOT NULL))");
        }
        Schema::create('rol_eventos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('role_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->json('cambios');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_eventos');
        Schema::dropIfExists('autorizaciones_acceso');
        Schema::dropIfExists('cargo_rol');
        Schema::table('roles', fn (Blueprint $t) => $t->dropColumn(['nombre', 'descripcion', 'activo', 'revision']));
    }
};
