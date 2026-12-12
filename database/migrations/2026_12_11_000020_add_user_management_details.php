<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('acceso_bloqueado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('motivo_bloqueo')->nullable();
            $table->timestamp('ultimo_acceso_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('acceso_bloqueado_por_id');
            $table->dropColumn(['motivo_bloqueo', 'ultimo_acceso_en']);
        });
    }
};
