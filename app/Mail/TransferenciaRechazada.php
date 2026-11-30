<?php

namespace App\Mail;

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
        return new Content(
            view: 'mail.transferencia-rechazada',
            text: 'mail.transferencia-rechazada-texto',
            with: ['pago' => Pago::with(['cuota.grupoFamiliar' => fn ($q) => $q->withTrashed()])->findOrFail($this->pagoId)],
        );
    }
}
