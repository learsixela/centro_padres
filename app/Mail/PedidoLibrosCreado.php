<?php

namespace App\Mail;

use App\Models\PedidoLibros;
use App\Services\Parametros;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Pedido de libros creado (§11): detalle, total y cómo pagarlo. */
class PedidoLibrosCreado extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public int $pedidoId) {}

    private function pedido(): PedidoLibros
    {
        return PedidoLibros::withTrashed()->with(['grupoFamiliar' => fn ($q) => $q->withTrashed(), 'items.hijo', 'items.libro.nivel'])->findOrFail($this->pedidoId);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pedido de libros '.$this->pedido()->numero().' · Centro de Padres');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.pedido-libros-creado',
            text: 'mail.pedido-libros-creado-texto',
            with: [
                'pedido' => $this->pedido(),
                'datosTransferencia' => app(Parametros::class)->datosTransferencia(),
            ],
        );
    }
}
