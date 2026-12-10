<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departamentos', function (Blueprint $table): void {
            $table->unique(['area_id', 'id'], 'departamentos_area_id_id_unique');
        });

        Schema::create('cargos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete();
            $table->foreignId('departamento_id')->nullable();
            $table->string('nombre', 100);
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->foreign(['area_id', 'departamento_id'], 'cargos_area_departamento_foreign')
                ->references(['area_id', 'id'])
                ->on('departamentos')
                ->restrictOnDelete();

            $table->index(['area_id', 'departamento_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargos');

        Schema::table('departamentos', function (Blueprint $table): void {
            $table->dropUnique('departamentos_area_id_id_unique');
        });
    }
};
