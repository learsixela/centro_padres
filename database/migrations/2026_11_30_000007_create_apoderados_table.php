<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apoderados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->enum('tipo_documento', ['rut', 'pasaporte', 'otro'])->default('rut');
            $table->text('documento_cifrado')->nullable();
            $table->char('documento_hash', 64)->nullable()->unique();
            $table->string('nombre', 150);
            $table->text('telefono_cifrado')->nullable();
            $table->string('email', 190)->nullable()->index();
            $table->enum('estado', ['importado', 'pendiente_validacion', 'activo', 'inactivo'])->index();
            $table->timestamps();
            $table->eliminacionConMotivo();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apoderados');
    }
};
