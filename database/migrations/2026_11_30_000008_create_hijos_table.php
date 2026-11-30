<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Del alumno solo se guarda nombre, nivel y curso (minimización, §12).
     */
    public function up(): void
    {
        Schema::create('hijos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_familiar_id')->constrained('grupos_familiares')->restrictOnDelete();
            $table->string('nombre', 150);
            $table->foreignId('nivel_id')->nullable()->constrained('niveles')->restrictOnDelete();
            $table->foreignId('curso_id')->nullable()->constrained('cursos')->nullOnDelete();
            $table->timestamps();
            $table->eliminacionConMotivo();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hijos');
    }
};
