<?php

namespace App\Mail;

use App\Models\SolicitudCorreccion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso al apoderado registrado (alguien pidió corregir sus datos) y a los
 * administradores (hay una solicitud por revisar). Sin datos sensibles.
 */
class SolicitudCorreccionRecibida extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $solicitudId,
        public bool $paraAdministrador,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->paraAdministrador
            ? 'Nueva solicitud de corrección por revisar'
            : 'Recibimos una solicitud sobre tus datos en el Centro de Padres');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.solicitud-recibida',
            text: 'mail.solicitud-recibida-texto',
            with: [
                'solicitud' => SolicitudCorreccion::find($this->solicitudId),
                'url' => $this->paraAdministrador ? route('admin.solicitudes') : route('login'),
            ],
        );
    }
}
