<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enlaces de activación de un solo uso (72 h). Se guarda solo el hash
     * SHA-256 del token, nunca el token en claro.
     */
    public function up(): void
    {
        Schema::create('tokens_activacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apoderado_id')->constrained('apoderados')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expira_at');
            $table->timestamp('usado_at')->nullable();
            $table->foreignId('enviado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tokens_activacion');
    }
};
