<?php

namespace App\Mail;

use App\Enums\EstadoPago;
use App\Models\AnioEscolar;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Pago;
use App\Services\CuotaService;
use App\Services\Parametros;
use App\Services\ReciboPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/**
 * Respuesta del formulario público "Consultar mi cuota": se envía solo al
 * correo registrado, con el estado y los recibos en PDF.
 */
class EstadoCuota extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  list<int>  $grupoIds */
    public function __construct(public array $grupoIds) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Estado de tu cuota · Centro de Padres');
    }

    /** @return Collection<int, Cuota> */
    private function cuotas()
    {
        $anio = AnioEscolar::activo();

        return Cuota::query()
            ->whereIn('grupo_familiar_id', GrupoFamiliar::query()->whereIn('id', $this->grupoIds)->pluck('id'))
            ->when($anio, fn ($q) => $q->where('anio_escolar_id', $anio->id))
            ->with(['grupoFamiliar', 'anioEscolar'])
            ->get();
    }

    public function content(): Content
    {
        $servicio = app(CuotaService::class);
        $parametros = app(Parametros::class);

        $items = $this->cuotas()->map(fn (Cuota $c) => [
            'grupo' => $c->grupoFamiliar->codigo,
            'anio' => $c->anioEscolar->anio,
            'resumen' => $servicio->resumen($c),
            'por_confirmar' => (int) $c->pagos()->where('estado', EstadoPago::PorConfirmar)->sum('monto'),
        ]);

        $datosTransferencia = collect([
            $parametros->get('transferencia_banco'),
            $parametros->get('transferencia_tipo_cuenta'),
            $parametros->get('transferencia_numero_cuenta'),
            $parametros->get('transferencia_titular'),
            $parametros->get('transferencia_rut'),
            $parametros->get('transferencia_email'),
        ])->filter()->join(' · ');

        return new Content(
            view: 'mail.estado-cuota',
            text: 'mail.estado-cuota-texto',
            with: [
                'cuotas' => $items,
                'adjuntos' => $this->pagosConRecibo()->count(),
                'datosTransferencia' => $datosTransferencia,
            ],
        );
    }

    private function pagosConRecibo()
    {
        return Pago::query()->whereIn('cuota_id', $this->cuotas()->pluck('id'))->vigentes()->orderBy('fecha_pago')->get();
    }

    public function attachments(): array
    {
        $recibos = app(ReciboPdfService::class);

        return $this->pagosConRecibo()
            ->map(fn (Pago $pago) => Attachment::fromData(fn () => $recibos->generar($pago), $recibos->nombreArchivo($pago))->withMime('application/pdf'))
            ->all();
    }
}
