<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pagos de cuota o de pedido de libros (exactamente uno de los dos).
     * Nunca se borran: se anulan (regla 6). Montos en pesos enteros.
     */
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuota_id')->nullable()->constrained('cuotas')->restrictOnDelete();
            // La FK a pedidos_libros se agrega en la fase 5, cuando exista la tabla.
            $table->unsignedBigInteger('pedido_libros_id')->nullable()->index();
            $table->unsignedInteger('monto');
            $table->enum('medio', ['efectivo', 'pos_debito', 'pos_credito', 'transferencia']);
            $table->enum('estado', ['por_confirmar', 'confirmado', 'rechazado'])->index();
            $table->dateTime('fecha_pago');
            $table->string('nro_comprobante', 50)->nullable();
            $table->foreignId('informado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('confirmado_at')->nullable()->index();
            $table->string('motivo_rechazo', 500)->nullable();
            $table->dateTime('anulado_at')->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo_anulacion', 500)->nullable();
            $table->timestamps();

            // No duplicar transferencias ni vouchers (NULL permitido para efectivo).
            $table->unique(['medio', 'nro_comprobante']);
        });

        DB::statement('ALTER TABLE pagos ADD CONSTRAINT pagos_cuota_xor_pedido CHECK ((cuota_id IS NULL) <> (pedido_libros_id IS NULL))');
        DB::statement('ALTER TABLE pagos ADD CONSTRAINT pagos_monto_positivo CHECK (monto > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
