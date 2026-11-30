<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apoderado_hijo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apoderado_id')->constrained('apoderados')->restrictOnDelete();
            $table->foreignId('hijo_id')->constrained('hijos')->restrictOnDelete();
            $table->foreignId('anio_escolar_id')->constrained('anios_escolares')->restrictOnDelete();
            $table->date('vigente_desde');
            $table->date('vigente_hasta')->nullable();
            $table->string('motivo_cierre', 255)->nullable();
            $table->timestamps();

            $table->index(['apoderado_id', 'vigente_hasta']);
            $table->index(['hijo_id', 'vigente_hasta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apoderado_hijo');
    }
};
