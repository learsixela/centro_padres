<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devoluciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuota_id')->constrained('cuotas')->restrictOnDelete();
            $table->foreignId('pago_id')->constrained('pagos')->restrictOnDelete();
            $table->unsignedInteger('monto');
            $table->enum('medio', ['efectivo', 'pos_debito', 'pos_credito', 'transferencia']);
            $table->dateTime('fecha');
            $table->foreignId('autorizado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo', 500);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE devoluciones ADD CONSTRAINT devoluciones_monto_positivo CHECK (monto > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('devoluciones');
    }
};
