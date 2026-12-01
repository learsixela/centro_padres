<?php

namespace App\Mail;

use App\Models\SolicitudDerecho;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Respuesta a una solicitud de derechos (§12), al correo registrado. Para
 * acceso/portabilidad adjunta los datos del titular en JSON. Como esos
 * datos viajan en la cola, el trabajo se guarda cifrado.
 */
class SolicitudDerechoRespondida extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $solicitudId,
        public ?array $datos = null,
    ) {}

    private function solicitud(): SolicitudDerecho
    {
        return SolicitudDerecho::query()->findOrFail($this->solicitudId);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Respuesta a tu solicitud de '.mb_strtolower($this->solicitud()->tipo->etiqueta()).' · Centro de Padres');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.derecho-respondido',
            text: 'mail.derecho-respondido-texto',
            with: ['solicitud' => $this->solicitud(), 'conDatos' => $this->datos !== null],
        );
    }

    public function attachments(): array
    {
        if ($this->datos === null) {
            return [];
        }

        $json = json_encode($this->datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return [Attachment::fromData(fn () => $json, 'mis-datos.json')->withMime('application/json')];
    }
}
