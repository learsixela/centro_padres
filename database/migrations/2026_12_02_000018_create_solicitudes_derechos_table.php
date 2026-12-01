<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Derechos del titular (§6.1, §12) y marcas de anonimización (retención
     * y supresión).
     */
    public function up(): void
    {
        Schema::create('solicitudes_derechos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apoderado_id')->constrained('apoderados')->restrictOnDelete();
            $table->enum('tipo', ['acceso', 'rectificacion', 'supresion', 'oposicion', 'portabilidad', 'bloqueo']);
            // Texto libre del titular: cifrado (puede traer datos personales).
            $table->text('detalle')->nullable();
            $table->enum('estado', ['pendiente', 'respondida'])->default('pendiente')->index();
            $table->date('plazo_respuesta')->index();
            $table->dateTime('respondida_at')->nullable();
            $table->foreignId('respondida_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('respuesta')->nullable();
            $table->timestamps();
        });

        Schema::table('grupos_familiares', function (Blueprint $table) {
            $table->dateTime('anonimizado_at')->nullable()->index();
        });

        Schema::table('apoderados', function (Blueprint $table) {
            $table->dateTime('anonimizado_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('apoderados', fn (Blueprint $table) => $table->dropColumn('anonimizado_at'));
        Schema::table('grupos_familiares', function (Blueprint $table) {
            $table->dropIndex(['anonimizado_at']);
            $table->dropColumn('anonimizado_at');
        });
        Schema::dropIfExists('solicitudes_derechos');
    }
};
