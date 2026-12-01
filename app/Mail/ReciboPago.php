<?php

namespace App\Mail;

use App\Models\GrupoFamiliar;
use App\Models\Pago;
use App\Services\ReciboPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Recibo de pago / transferencia confirmada (§11), de cuota o de libros, con el PDF adjunto. */
class ReciboPago extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public int $pagoId) {}

    private function pago(): Pago
    {
        return Pago::with(['cuota.anioEscolar', 'pedido'])->findOrFail($this->pagoId);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Recibo de pago '.$this->pago()->numeroRecibo().' · Centro de Padres');
    }

    public function content(): Content
    {
        $pago = $this->pago();

        return new Content(
            view: 'mail.recibo-pago',
            text: 'mail.recibo-pago-texto',
            with: [
                'pago' => $pago,
                'codigo' => GrupoFamiliar::withTrashed()->find($pago->grupoFamiliarId())?->codigo,
                'resumen' => app(ReciboPdfService::class)->resumen($pago),
                'de' => $pago->esDeLibros() ? 'del pedido' : 'de la cuota',
            ],
        );
    }

    public function attachments(): array
    {
        $pago = $this->pago();

        if (! $pago->cuenta()) {
            return [];
        }

        $recibos = app(ReciboPdfService::class);

        return [
            Attachment::fromData(fn () => $recibos->generar($pago), $recibos->nombreArchivo($pago))->withMime('application/pdf'),
        ];
    }
}
