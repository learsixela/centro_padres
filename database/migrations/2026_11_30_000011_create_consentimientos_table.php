<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consentimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apoderado_id')->constrained('apoderados')->restrictOnDelete();
            $table->string('version_politica', 20);
            $table->timestamp('aceptado_at');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['apoderado_id', 'version_politica']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consentimientos');
    }
};
