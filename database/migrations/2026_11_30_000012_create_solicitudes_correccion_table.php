<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_correccion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apoderado_id')->constrained('apoderados')->restrictOnDelete();
            $table->string('solicitante_nombre', 150);
            $table->string('solicitante_email', 190);
            // JSON cifrado (cast encrypted:array): puede contener RUT y teléfono.
            $table->text('datos_propuestos')->nullable();
            $table->text('motivo');
            $table->enum('tipo', ['correccion_datos', 'cambio_apoderado']);
            $table->enum('estado', ['pendiente', 'aprobada', 'rechazada'])->default('pendiente')->index();
            $table->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revisado_at')->nullable();
            $table->text('comentario_revision')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_correccion');
    }
};
