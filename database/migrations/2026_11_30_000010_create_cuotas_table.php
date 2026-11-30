<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_familiar_id')->constrained('grupos_familiares')->restrictOnDelete();
            $table->foreignId('anio_escolar_id')->constrained('anios_escolares')->restrictOnDelete();
            $table->unsignedInteger('monto');
            $table->enum('estado', ['pendiente', 'parcial', 'pagada', 'exenta'])->default('pendiente')->index();
            $table->string('motivo_exencion', 500)->nullable();
            $table->timestamps();

            // Una cuota por grupo familiar y año (regla 4).
            $table->unique(['grupo_familiar_id', 'anio_escolar_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuotas');
    }
};
