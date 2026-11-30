<?php

namespace App\Livewire\Panel;

use App\Enums\EstadoCuota;
use App\Enums\MedioPago;
use App\Models\AnioEscolar;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Pago;
use App\Services\CuotaService;
use App\Services\DevolucionService;
use App\Services\Pagos\PagoException;
use App\Services\PagoService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Cuota y pagos del grupo en la ficha (§10): registrar pago, validar
 * transferencias, anular (admin), devoluciones, exención (admin) y recibos.
 */
class CuotaGrupo extends Component
{
    #[Locked]
    public int $grupoId;

    /** Formulario de pago */
    public string $medio = 'efectivo';

    public string $monto = '';

    public string $fecha = '';

    public string $comprobante = '';

    /** Acción con motivo sobre un pago: ['tipo' => rechazar|anular|devolver|exentar, 'id' => ?int] */
    public ?array $accion = null;

    public string $motivo = '';

    public string $montoDevolucion = '';

    public string $medioDevolucion = 'transferencia';

    public function mount(int $grupoId): void
    {
        $this->grupoId = $grupoId;
        $this->fecha = now()->toDateString();
    }

    private function cuota(): ?Cuota
    {
        $anio = AnioEscolar::activo();

        return $anio
            ? Cuota::query()->where('grupo_familiar_id', $this->grupoId)->where('anio_escolar_id', $anio->id)->first()
            : null;
    }

    private function pagoDeLaCuota(int $id): Pago
    {
        return Pago::query()->where('cuota_id', $this->cuota()?->id)->findOrFail($id);
    }

    public function registrar(PagoService $pagos, CuotaService $cuotas): void
    {
        $cuota = $this->cuota() ?? abort(404);
        $this->authorize('create', Pago::class);

        $medio = MedioPago::tryFrom($this->medio);

        $this->validate([
            'medio' => ['required', Rule::enum(MedioPago::class)],
            'monto' => ['required', 'integer', 'min:1', 'max:'.max(1, $cuotas->saldo($cuota))],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'comprobante' => [$medio?->requiereComprobante() ? 'required' : 'nullable', 'string', 'max:50'],
        ], [
            'monto.max' => 'El monto no puede superar el saldo de la cuota (:max).',
            'comprobante.required' => $medio?->esPos() ? 'El voucher es obligatorio para POS.' : 'El número de operación es obligatorio.',
        ], ['comprobante' => 'comprobante']);

        try {
            $pagos->registrar($cuota, (int) $this->monto, $medio, Carbon::parse($this->fecha), $this->comprobante ?: null, auth()->user());
        } catch (PagoException $e) {
            $this->addError('monto', $e->getMessage());

            return;
        }

        $this->reset('monto', 'comprobante');
        $this->medio = 'efectivo';
        session()->flash('status', 'Pago registrado. Se envió el recibo a los apoderados.');
    }

    public function confirmar(int $id, PagoService $pagos): void
    {
        $pago = $this->pagoDeLaCuota($id);
        $this->authorize('confirmar', $pago);

        try {
            $pagos->confirmar($pago, auth()->user());
            session()->flash('status', 'Transferencia confirmada. Se envió el recibo.');
        } catch (PagoException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function pedir(string $tipo, ?int $id = null): void
    {
        abort_unless(in_array($tipo, ['rechazar', 'anular', 'devolver', 'exentar'], true), 400);

        $this->accion = ['tipo' => $tipo, 'id' => $id];
        $this->reset('motivo', 'montoDevolucion');
        $this->resetErrorBag();

        if ($tipo === 'devolver' && $cuota = $this->cuota()) {
            $exceso = app(CuotaService::class)->exceso($cuota);
            $this->montoDevolucion = $exceso > 0 ? (string) $exceso : '';
        }
    }

    public function cancelar(): void
    {
        $this->reset('accion', 'motivo', 'montoDevolucion');
    }

    public function ejecutar(PagoService $pagos, DevolucionService $devoluciones, CuotaService $cuotas): void
    {
        $this->validate(['motivo' => ['required', 'string', 'min:5', 'max:500']]);
        $tipo = $this->accion['tipo'] ?? null;

        try {
            switch ($tipo) {
                case 'rechazar':
                    $pago = $this->pagoDeLaCuota($this->accion['id']);
                    $this->authorize('rechazar', $pago);
                    $pagos->rechazar($pago, auth()->user(), $this->motivo);
                    session()->flash('status', 'Transferencia rechazada. Se avisó a los apoderados.');
                    break;

                case 'anular':
                    $pago = $this->pagoDeLaCuota($this->accion['id']);
                    $this->authorize('anular', $pago);
                    $pagos->anular($pago, auth()->user(), $this->motivo);
                    session()->flash('status', 'Pago anulado.');
                    break;

                case 'devolver':
                    $pago = $this->pagoDeLaCuota($this->accion['id']);
                    $this->authorize('devolver', $pago);
                    $this->validate([
                        'montoDevolucion' => ['required', 'integer', 'min:1'],
                        'medioDevolucion' => ['required', Rule::in([MedioPago::Efectivo->value, MedioPago::Transferencia->value])],
                    ], [], ['montoDevolucion' => 'monto a devolver']);
                    $devoluciones->registrar(
                        $this->cuota(),
                        $pago,
                        (int) $this->montoDevolucion,
                        MedioPago::from($this->medioDevolucion),
                        now(),
                        $this->motivo,
                        auth()->user(),
                    );
                    session()->flash('status', 'Devolución registrada.');
                    break;

                case 'exentar':
                    $cuota = $this->cuota() ?? abort(404);
                    $this->authorize('exentar', $cuota);
                    $cuotas->marcarExenta($cuota, $this->motivo);
                    session()->flash('status', 'Cuota marcada como exenta.');
                    break;

                default:
                    abort(400);
            }
        } catch (PagoException|InvalidArgumentException $e) {
            $this->addError('motivo', $e->getMessage());

            return;
        }

        $this->reset('accion', 'motivo', 'montoDevolucion');
    }

    public function quitarExencion(CuotaService $cuotas): void
    {
        $cuota = $this->cuota() ?? abort(404);
        $this->authorize('exentar', $cuota);

        $cuotas->quitarExencion($cuota);
        session()->flash('status', 'Se quitó la exención; el estado se recalculó con los pagos.');
    }

    #[On('grupo-actualizado')]
    public function refrescar(): void {}

    public function render(CuotaService $cuotas)
    {
        $cuota = $this->cuota();
        $grupo = GrupoFamiliar::withTrashed()->find($this->grupoId);

        return view('livewire.panel.cuota-grupo', [
            'cuota' => $cuota,
            'grupo' => $grupo,
            'anio' => AnioEscolar::activo(),
            'resumen' => $cuota ? $cuotas->resumen($cuota) : null,
            'pagos' => $cuota
                ? $cuota->pagos()->with(['informadoPor:id,name', 'confirmadoPor:id,name', 'anuladoPor:id,name'])->withSum('devoluciones', 'monto')->orderByDesc('fecha_pago')->orderByDesc('id')->get()
                : collect(),
            'devoluciones' => $cuota ? $cuota->devoluciones()->with('autorizadoPor:id,name')->orderByDesc('fecha')->get() : collect(),
            'medios' => MedioPago::opciones(),
            'exenta' => $cuota?->estado === EstadoCuota::Exenta,
        ]);
    }
}
