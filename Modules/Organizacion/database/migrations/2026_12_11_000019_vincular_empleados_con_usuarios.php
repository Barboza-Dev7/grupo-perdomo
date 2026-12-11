<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('acceso_bloqueado_en')->nullable();
            $table->unsignedInteger('version_acceso')->default(0);
        });
        Schema::table('empleados', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
        });
        Schema::create('empleado_acceso_eventos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('autor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 32);
            $table->string('nombre_cuenta');
            $table->string('correo_cuenta');
            $table->timestamp('created_at');
            $table->index(['empleado_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empleado_acceso_eventos');
        Schema::table('empleados', function (Blueprint $table): void {
            $table->dropUnique(['user_id']);
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['acceso_bloqueado_en', 'version_acceso']);
        });
    }
};
