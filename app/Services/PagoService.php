<?php

namespace App\Services;

use App\Enums\EstadoApoderado;
use App\Enums\EstadoCuota;
use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\MedioPago;
use App\Mail\PedidoLibrosPagado;
use App\Mail\ReciboPago;
use App\Mail\TransferenciaRechazada;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Pago;
use App\Models\PedidoLibros;
use App\Models\User;
use App\Services\Pagos\PagoException;
use App\Support\Formato;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Pagos de cuota y de pedidos de libros (§7, reglas 2–5). Todo lo que toca
 * dinero va en una transacción con bloqueo del destino (cuota o pedido) y
 * recalcula su estado.
 */
class PagoService
{
    public function __construct(
        private CuotaService $cuotas,
        private PedidoLibrosService $pedidos,
        private AuditoriaService $auditoria,
    ) {}

    /**
     * Regla 2: pago registrado por el personal (efectivo, POS o una
     * transferencia ya vista en la cartola). Nace `confirmado`.
     */
    public function registrar(
        Cuota|PedidoLibros $destino,
        int $monto,
        MedioPago $medio,
        CarbonInterface $fecha,
        ?string $comprobante,
        User $usuario,
    ): Pago {
        $comprobante = $this->normalizarComprobante($medio, $comprobante);

        [$pago, $pedidoPagado] = DB::transaction(function () use ($destino, $monto, $medio, $fecha, $comprobante, $usuario) {
            $destino = $this->bloquear($destino);
            $this->validarConfirmable($destino, $monto);

            $pago = $this->crear($this->columnaDestino($destino) + [
                'monto' => $monto,
                'medio' => $medio,
                'estado' => EstadoPago::Confirmado,
                'fecha_pago' => $fecha,
                'nro_comprobante' => $comprobante,
                'informado_por' => $usuario->id,
                'confirmado_por' => $usuario->id,
                'confirmado_at' => now(),
            ]);

            return [$pago, $this->recalcular($destino)];
        });

        $this->avisarPago($pago, $pedidoPagado);

        return $pago;
    }

    /**
     * Regla 3: transferencia informada (por el apoderado en el formulario
     * público o por un ejecutivo). Nace `por_confirmar` y no cuenta hasta
     * que se confirme. Si el mismo n.° de operación fue rechazado antes para
     * este mismo destino, se reabre en vez de crear un pago nuevo.
     */
    public function informarTransferencia(
        Cuota|PedidoLibros $destino,
        int $monto,
        CarbonInterface $fecha,
        string $nroOperacion,
        ?User $informadoPor = null,
    ): Pago {
        $nro = $this->normalizarComprobante(MedioPago::Transferencia, $nroOperacion);

        if ($monto <= 0) {
            throw new PagoException('El monto debe ser mayor que cero.');
        }

        if ($destino instanceof PedidoLibros && $destino->estado === EstadoPedido::Anulado) {
            throw new PagoException('El pedido está anulado.');
        }

        return DB::transaction(function () use ($destino, $monto, $fecha, $nro, $informadoPor) {
            $existente = Pago::query()
                ->where('medio', MedioPago::Transferencia)
                ->where('nro_comprobante', $nro)
                ->lockForUpdate()
                ->first();

            if ($existente) {
                if ($this->esDelDestino($existente, $destino) && $existente->estado === EstadoPago::Rechazado) {
                    $existente->update([
                        'monto' => $monto,
                        'fecha_pago' => $fecha,
                        'estado' => EstadoPago::PorConfirmar,
                        'motivo_rechazo' => null,
                        'informado_por' => $informadoPor?->id,
                        'confirmado_por' => null,
                        'confirmado_at' => null,
                    ]);

                    return $existente;
                }

                throw new PagoException('Ese número de operación ya fue informado.');
            }

            return $this->crear($this->columnaDestino($destino) + [
                'monto' => $monto,
                'medio' => MedioPago::Transferencia,
                'estado' => EstadoPago::PorConfirmar,
                'fecha_pago' => $fecha,
                'nro_comprobante' => $nro,
                'informado_por' => $informadoPor?->id,
            ]);
        });
    }

    /** Un ejecutivo valida la transferencia contra la cartola (regla 3). */
    public function confirmar(Pago $pago, User $usuario): void
    {
        $pedidoPagado = DB::transaction(function () use ($pago, $usuario) {
            $pago = Pago::query()->lockForUpdate()->findOrFail($pago->id);

            if ($pago->estado !== EstadoPago::PorConfirmar) {
                throw new PagoException('Solo se pueden confirmar pagos por confirmar.');
            }

            $destino = $this->bloquear($pago->destino());
            $this->validarConfirmable($destino, $pago->monto);

            $pago->update([
                'estado' => EstadoPago::Confirmado,
                'confirmado_por' => $usuario->id,
                'confirmado_at' => now(),
            ]);

            return $this->recalcular($destino);
        });

        $this->avisarPago($pago->fresh(), $pedidoPagado);
    }

    public function rechazar(Pago $pago, User $usuario, string $motivo): void
    {
        if (trim($motivo) === '') {
            throw new PagoException('El rechazo requiere un motivo.');
        }

        DB::transaction(function () use ($pago, $usuario, $motivo) {
            $pago = Pago::query()->lockForUpdate()->findOrFail($pago->id);

            if ($pago->estado !== EstadoPago::PorConfirmar) {
                throw new PagoException('Solo se pueden rechazar pagos por confirmar.');
            }

            $pago->update([
                'estado' => EstadoPago::Rechazado,
                'motivo_rechazo' => mb_substr(trim($motivo), 0, 500),
                'confirmado_por' => $usuario->id,
                'confirmado_at' => now(),
            ]);

            $this->recalcular($this->bloquear($pago->destino()));
        });

        foreach ($this->correosDelPago($pago) as $email) {
            Mail::to($email)->queue(new TransferenciaRechazada($pago->id));
        }
    }

    /** Regla 4: solo administrador, con motivo. Nunca se borra el pago. */
    public function anular(Pago $pago, User $admin, string $motivo): void
    {
        if (trim($motivo) === '') {
            throw new PagoException('La anulación requiere un motivo.');
        }

        DB::transaction(function () use ($pago, $admin, $motivo) {
            $pago = Pago::query()->lockForUpdate()->findOrFail($pago->id);

            if ($pago->estaAnulado()) {
                throw new PagoException('El pago ya está anulado.');
            }

            if ($pago->estado !== EstadoPago::Confirmado) {
                throw new PagoException('Solo se anulan pagos confirmados; los por confirmar se rechazan.');
            }

            if ($pago->devoluciones()->exists()) {
                throw new PagoException('El pago tiene devoluciones registradas: no se puede anular.');
            }

            $pago->update([
                'anulado_at' => now(),
                'anulado_por' => $admin->id,
                'motivo_anulacion' => mb_substr(trim($motivo), 0, 500),
            ]);

            $this->recalcular($this->bloquear($pago->destino()));

            $this->auditoria->registrar('anular_pago', $pago, ['monto' => $pago->monto, 'motivo' => $motivo]);
        });
    }

    /** Correos de los apoderados vigentes del grupo (para recibos y avisos). */
    public function correosDelGrupo(GrupoFamiliar $grupo): array
    {
        return $grupo->correosApoderados();
    }

    /** Lo que falta para completar la cuota o el pedido. */
    public function saldo(Cuota|PedidoLibros $destino): int
    {
        return $destino instanceof Cuota ? $this->cuotas->saldo($destino) : $this->pedidos->saldo($destino);
    }

    private function correosDelPago(Pago $pago): array
    {
        $grupo = GrupoFamiliar::withTrashed()->find($pago->grupoFamiliarId());

        return $grupo ? $grupo->correosApoderados() : [];
    }

    private function avisarPago(Pago $pago, bool $pedidoPagado): void
    {
        foreach ($this->correosDelPago($pago) as $email) {
            Mail::to($email)->queue(new ReciboPago($pago->id));

            if ($pedidoPagado) {
                Mail::to($email)->queue(new PedidoLibrosPagado($pago->pedido_libros_id));
            }
        }
    }

    private function crear(array $atributos): Pago
    {
        try {
            return Pago::create($atributos);
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23000') {
                throw new PagoException('Ese número de comprobante ya fue registrado.');
            }

            throw $e;
        }
    }

    private function columnaDestino(Cuota|PedidoLibros $destino): array
    {
        return $destino instanceof Cuota
            ? ['cuota_id' => $destino->id]
            : ['pedido_libros_id' => $destino->id];
    }

    private function esDelDestino(Pago $pago, Cuota|PedidoLibros $destino): bool
    {
        return $destino instanceof Cuota
            ? $pago->cuota_id === $destino->id
            : $pago->pedido_libros_id === $destino->id;
    }

    private function bloquear(Cuota|PedidoLibros $destino): Cuota|PedidoLibros
    {
        return $destino::query()->lockForUpdate()->findOrFail($destino->id);
    }

    /** Recalcula el estado; true si un pedido acaba de quedar pagado. */
    private function recalcular(Cuota|PedidoLibros $destino): bool
    {
        if ($destino instanceof Cuota) {
            $this->cuotas->recalcular($destino);

            return false;
        }

        return $this->pedidos->recalcular($destino);
    }

    /**
     * Reglas para que un pago cuente: cuota no exenta o pedido vigente, grupo
     * con al menos un apoderado validado (regla 11) y sin pasar el saldo (§8).
     */
    private function validarConfirmable(Cuota|PedidoLibros $destino, int $monto): void
    {
        if ($monto <= 0) {
            throw new PagoException('El monto debe ser mayor que cero.');
        }

        if ($destino instanceof Cuota && $destino->estado === EstadoCuota::Exenta) {
            throw new PagoException('La cuota está exenta: no corresponde registrar pagos.');
        }

        if ($destino instanceof PedidoLibros && $destino->estado === EstadoPedido::Anulado) {
            throw new PagoException('El pedido está anulado.');
        }

        $grupo = GrupoFamiliar::withTrashed()->findOrFail($destino->grupo_familiar_id);

        if ($grupo->trashed()) {
            throw new PagoException('El grupo familiar está eliminado.');
        }

        $validado = $grupo->apoderadosVigentes()
            ->whereIn('estado', [EstadoApoderado::Activo, EstadoApoderado::Importado])
            ->exists();

        if (! $validado) {
            throw new PagoException('El apoderado aún no está validado: valídalo antes de confirmar pagos (regla 11).');
        }

        $saldo = $this->saldo($destino);

        if ($monto > $saldo) {
            $de = $destino instanceof Cuota ? 'de la cuota' : 'del pedido';

            throw new PagoException("El monto supera el saldo {$de} (".Formato::pesos($saldo).').');
        }
    }

    private function normalizarComprobante(MedioPago $medio, ?string $comprobante): ?string
    {
        $comprobante = $comprobante === null ? '' : strtoupper(preg_replace('/\s+/', '', $comprobante) ?? '');

        if (! $medio->requiereComprobante()) {
            return null;
        }

        if ($comprobante === '') {
            throw new PagoException($medio->esPos()
                ? 'El voucher es obligatorio para pagos con POS.'
                : 'El número de operación es obligatorio para transferencias.');
        }

        return mb_substr($comprobante, 0, 50);
    }
}
