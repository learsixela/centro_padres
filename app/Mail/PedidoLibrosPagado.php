<?php

namespace App\Mail;

use App\Models\PedidoLibros;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Pedido de libros pagado (§11). */
class PedidoLibrosPagado extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public int $pedidoId) {}

    private function pedido(): PedidoLibros
    {
        return PedidoLibros::withTrashed()->with(['grupoFamiliar' => fn ($q) => $q->withTrashed()])->findOrFail($this->pedidoId);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pedido de libros '.$this->pedido()->numero().' pagado · Centro de Padres');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.pedido-libros-pagado',
            text: 'mail.pedido-libros-pagado-texto',
            with: ['pedido' => $this->pedido()],
        );
    }
}
