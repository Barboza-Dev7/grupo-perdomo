<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('actividad_acceso', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users');
            $table->string('accion', 64);
            $table->string('recurso', 32);
            $table->unsignedBigInteger('recurso_id')->nullable();
            $table->string('sesion_huella', 64)->nullable();
            $table->json('detalle');
            $table->timestampTz('created_at');
            $table->index(['accion', 'id']);
            $table->index(['actor_id', 'id']);
            $table->index(['sesion_huella', 'accion']);
        });

        Schema::create('sesiones_revocadas', function (Blueprint $table): void {
            $table->string('huella', 64)->primary();
            $table->timestampTz('vence_en')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesiones_revocadas');
        Schema::dropIfExists('actividad_acceso');
    }
};
