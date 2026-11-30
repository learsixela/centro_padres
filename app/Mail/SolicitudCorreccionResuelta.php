<?php

namespace App\Mail;

use App\Models\SolicitudCorreccion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SolicitudCorreccionResuelta extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public int $solicitudId) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Respuesta a tu solicitud al Centro de Padres');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.solicitud-resuelta',
            text: 'mail.solicitud-resuelta-texto',
            with: ['solicitud' => SolicitudCorreccion::find($this->solicitudId)],
        );
    }
}
