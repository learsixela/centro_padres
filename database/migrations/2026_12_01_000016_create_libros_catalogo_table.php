<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Catálogo de libros por año, nivel y asignatura (§6.1). Precios en pesos enteros. */
    public function up(): void
    {
        Schema::create('libros_catalogo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_escolar_id')->constrained('anios_escolares')->restrictOnDelete();
            $table->foreignId('nivel_id')->constrained('niveles')->restrictOnDelete();
            $table->enum('asignatura', ['matematicas', 'lenguaje']);
            $table->unsignedInteger('precio');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['anio_escolar_id', 'nivel_id', 'asignatura']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libros_catalogo');
    }
};
