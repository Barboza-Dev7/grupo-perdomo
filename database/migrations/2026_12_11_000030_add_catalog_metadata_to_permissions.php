<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(config('permission.table_names.permissions'), function (Blueprint $table): void {
            $table->string('modulo', 80)->nullable();
            $table->string('grupo', 80)->nullable();
            $table->string('nombre_visible', 150)->nullable();
            $table->text('descripcion')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table(config('permission.table_names.permissions'), function (Blueprint $table): void {
            $table->dropColumn(['modulo', 'grupo', 'nombre_visible', 'descripcion']);
        });
    }
};
