<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ActivacionCuenta extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nombre,
        public string $url,
        public int $horas,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Activa tu cuenta del Centro de Padres');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.activacion-cuenta', text: 'mail.activacion-cuenta-texto');
    }
}
