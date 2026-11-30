<?php

namespace App\Services;

use App\Enums\EstadoApoderado;
use App\Enums\EstadoCuota;
use App\Enums\EstadoPago;
use App\Enums\MedioPago;
use App\Mail\ReciboPago;
use App\Mail\TransferenciaRechazada;
use App\Models\Apoderado;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Pago;
use App\Models\User;
use App\Services\Pagos\PagoException;
use App\Support\Formato;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Pagos de cuota (§7, reglas 2–4). Todo lo que toca dinero va en una
 * transacción con bloqueo de la cuota y recalcula su estado.
 */
class PagoService
{
    public function __construct(
        private CuotaService $cuotas,
        private AuditoriaService $auditoria,
    ) {}

    /**
     * Regla 2: pago registrado por el personal (efectivo, POS o una
     * transferencia ya vista en la cartola). Nace `confirmado`.
     */
    public function registrar(
        Cuota $cuota,
        int $monto,
        MedioPago $medio,
        CarbonInterface $fecha,
        ?string $comprobante,
        User $usuario,
    ): Pago {
        $comprobante = $this->normalizarComprobante($medio, $comprobante);

        $pago = DB::transaction(function () use ($cuota, $monto, $medio, $fecha, $comprobante, $usuario) {
            $cuota = $this->bloquear($cuota);
            $this->validarConfirmable($cuota, $monto);

            $pago = $this->crear([
                'cuota_id' => $cuota->id,
                'monto' => $monto,
                'medio' => $medio,
                'estado' => EstadoPago::Confirmado,
                'fecha_pago' => $fecha,
                'nro_comprobante' => $comprobante,
                'informado_por' => $usuario->id,
                'confirmado_por' => $usuario->id,
                'confirmado_at' => now(),
            ]);

            $this->cuotas->recalcular($cuota);

            return $pago;
        });

        $this->enviarRecibo($pago);

        return $pago;
    }

    /**
     * Regla 3: transferencia informada (por el apoderado en el formulario
     * público o por un ejecutivo). Nace `por_confirmar` y no cuenta hasta
     * que se confirme. Si el mismo n.° de operación fue rechazado antes para
     * esta misma cuota, se reabre en vez de crear un pago nuevo.
     */
    public function informarTransferencia(
        Cuota $cuota,
        int $monto,
        CarbonInterface $fecha,
        string $nroOperacion,
        ?User $informadoPor = null,
    ): Pago {
        $nro = $this->normalizarComprobante(MedioPago::Transferencia, $nroOperacion);

        if ($monto <= 0) {
            throw new PagoException('El monto debe ser mayor que cero.');
        }

        return DB::transaction(function () use ($cuota, $monto, $fecha, $nro, $informadoPor) {
            $existente = Pago::query()
                ->where('medio', MedioPago::Transferencia)
                ->where('nro_comprobante', $nro)
                ->lockForUpdate()
                ->first();

            if ($existente) {
                if ($existente->cuota_id === $cuota->id && $existente->estado === EstadoPago::Rechazado) {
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

            return $this->crear([
                'cuota_id' => $cuota->id,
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
        DB::transaction(function () use ($pago, $usuario) {
            $pago = Pago::query()->lockForUpdate()->findOrFail($pago->id);

            if ($pago->estado !== EstadoPago::PorConfirmar) {
                throw new PagoException('Solo se pueden confirmar pagos por confirmar.');
            }

            $cuota = $this->bloquear($pago->cuota);
            $this->validarConfirmable($cuota, $pago->monto);

            $pago->update([
                'estado' => EstadoPago::Confirmado,
                'confirmado_por' => $usuario->id,
                'confirmado_at' => now(),
            ]);

            $this->cuotas->recalcular($cuota);
        });

        $this->enviarRecibo($pago->fresh());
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

            $this->cuotas->recalcular($this->bloquear($pago->cuota));
        });

        foreach ($this->correosDelGrupo($pago->cuota->grupoFamiliar) as $email) {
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

            $this->cuotas->recalcular($this->bloquear($pago->cuota));

            $this->auditoria->registrar('anular_pago', $pago, ['monto' => $pago->monto, 'motivo' => $motivo]);
        });
    }

    /** Correos de los apoderados vigentes del grupo (para recibos y avisos). */
    public function correosDelGrupo(GrupoFamiliar $grupo): array
    {
        return $grupo->apoderadosVigentes()
            ->whereNotNull('email')
            ->pluck('email')
            ->map(fn ($e) => mb_strtolower($e))
            ->unique()
            ->values()
            ->all();
    }

    private function enviarRecibo(Pago $pago): void
    {
        foreach ($this->correosDelGrupo($pago->cuota->grupoFamiliar) as $email) {
            Mail::to($email)->queue(new ReciboPago($pago->id));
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

    private function bloquear(Cuota $cuota): Cuota
    {
        return Cuota::query()->lockForUpdate()->findOrFail($cuota->id);
    }

    /**
     * Reglas para que un pago cuente: cuota no exenta, grupo con al menos
     * un apoderado validado (regla 11) y sin pasar el monto de la cuota (§8).
     */
    private function validarConfirmable(Cuota $cuota, int $monto): void
    {
        if ($monto <= 0) {
            throw new PagoException('El monto debe ser mayor que cero.');
        }

        if ($cuota->estado === EstadoCuota::Exenta) {
            throw new PagoException('La cuota está exenta: no corresponde registrar pagos.');
        }

        $grupo = GrupoFamiliar::withTrashed()->findOrFail($cuota->grupo_familiar_id);

        if ($grupo->trashed()) {
            throw new PagoException('El grupo familiar está eliminado.');
        }

        $validado = $grupo->apoderadosVigentes()
            ->whereIn('estado', [EstadoApoderado::Activo, EstadoApoderado::Importado])
            ->exists();

        if (! $validado) {
            throw new PagoException('El apoderado aún no está validado: valídalo antes de confirmar pagos (regla 11).');
        }

        $saldo = $this->cuotas->saldo($cuota);

        if ($monto > $saldo) {
            throw new PagoException('El monto supera el saldo de la cuota ('.Formato::pesos($saldo).').');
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
