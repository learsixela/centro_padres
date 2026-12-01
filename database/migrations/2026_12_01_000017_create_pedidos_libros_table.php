<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pedidos de libros del grupo familiar (§6.1) y sus ítems. El precio
     * unitario se copia al crear el pedido. Los pedidos no se borran: se anulan.
     */
    public function up(): void
    {
        Schema::create('pedidos_libros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_familiar_id')->constrained('grupos_familiares')->restrictOnDelete();
            $table->foreignId('anio_escolar_id')->constrained('anios_escolares')->restrictOnDelete();
            $table->enum('estado', ['pendiente_pago', 'pagado', 'entregado', 'anulado'])->default('pendiente_pago')->index();
            $table->unsignedInteger('total');
            // Null si lo creó el apoderado desde el enlace público.
            $table->foreignId('creado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('entregado_at')->nullable();
            $table->foreignId('entregado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('anulado_at')->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo_anulacion', 500)->nullable();
            $table->timestamps();
            $table->eliminacionConMotivo();
        });

        DB::statement('ALTER TABLE pedidos_libros ADD CONSTRAINT pedidos_total_positivo CHECK (total > 0)');

        Schema::create('pedido_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_libros_id')->constrained('pedidos_libros')->restrictOnDelete();
            $table->foreignId('hijo_id')->constrained('hijos')->restrictOnDelete();
            $table->foreignId('libro_catalogo_id')->constrained('libros_catalogo')->restrictOnDelete();
            $table->unsignedInteger('precio_unitario');
            $table->timestamps();

            // Dentro de un pedido, un libro una vez por hijo. Entre pedidos no
            // anulados se valida en la aplicación (§6.1).
            $table->unique(['pedido_libros_id', 'hijo_id', 'libro_catalogo_id']);
            $table->index(['hijo_id', 'libro_catalogo_id']);
        });

        // FK pendiente desde la fase 4. RESTRICT: el CHECK "cuota xor pedido"
        // impide SET NULL, y los pagos nunca se borran.
        Schema::table('pagos', function (Blueprint $table) {
            $table->foreign('pedido_libros_id')->references('id')->on('pedidos_libros')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropForeign(['pedido_libros_id']);
        });
        Schema::dropIfExists('pedido_items');
        Schema::dropIfExists('pedidos_libros');
    }
};
