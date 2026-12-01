<?php

namespace App\Mail;

use App\Models\GrupoFamiliar;
use App\Models\Pago;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TransferenciaRechazada extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public int $pagoId) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'No pudimos validar tu transferencia · Centro de Padres');
    }

    public function content(): Content
    {
        $pago = Pago::with(['cuota.anioEscolar', 'pedido'])->findOrFail($this->pagoId);

        return new Content(
            view: 'mail.transferencia-rechazada',
            text: 'mail.transferencia-rechazada-texto',
            with: [
                'pago' => $pago,
                'codigo' => GrupoFamiliar::withTrashed()->find($pago->grupoFamiliarId())?->codigo,
            ],
        );
    }
}
