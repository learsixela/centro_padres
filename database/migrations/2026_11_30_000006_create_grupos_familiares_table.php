<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grupos_familiares', function (Blueprint $table) {
            $table->id();
            // Se asigna justo después de insertar (GF-00123), por eso admite NULL.
            $table->string('codigo', 20)->nullable()->unique();
            $table->text('notas')->nullable();
            $table->boolean('revision_pendiente')->default(false)->index();
            $table->string('motivo_revision', 255)->nullable();
            $table->timestamps();
            $table->eliminacionConMotivo();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grupos_familiares');
    }
};
