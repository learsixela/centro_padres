<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_escolar_id')->constrained('anios_escolares')->restrictOnDelete();
            $table->foreignId('nivel_id')->constrained('niveles')->restrictOnDelete();
            $table->string('nombre', 100);
            $table->timestamps();

            $table->unique(['anio_escolar_id', 'nivel_id', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cursos');
    }
};
