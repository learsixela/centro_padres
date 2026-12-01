<?php

namespace App\Mail;

use App\Models\SolicitudDerecho;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Acuse al titular (correo registrado) y aviso a los administradores. Sin datos personales. */
class SolicitudDerechoRecibida extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $solicitudId,
        public bool $paraAdministrador,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->paraAdministrador
            ? 'Nueva solicitud de derechos por responder'
            : 'Recibimos tu solicitud sobre tus datos personales');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.derecho-recibido',
            text: 'mail.derecho-recibido-texto',
            with: [
                'solicitud' => SolicitudDerecho::query()->findOrFail($this->solicitudId),
                'url' => $this->paraAdministrador ? route('admin.derechos') : null,
            ],
        );
    }
}
