<?php

namespace App\Mail;

use App\Models\GrupoFamiliar;
use App\Models\PedidoLibros;
use App\Services\PedidoLibrosService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * Respuesta del formulario público "Comprar libros": se envía solo al
 * correo registrado. Por cada grupo trae el enlace firmado (válido
 * MINUTOS minutos desde el envío) o el motivo por el que aún no puede
 * comprar, y el estado de sus pedidos.
 */
class AccesoLibros extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public const MINUTOS = 60;

    /** @param  list<int>  $grupoIds */
    public function __construct(public array $grupoIds) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Compra de libros · Centro de Padres');
    }

    public function content(): Content
    {
        $servicio = app(PedidoLibrosService::class);

        $grupos = GrupoFamiliar::query()->whereIn('id', $this->grupoIds)->orderBy('id')->get()->map(function (GrupoFamiliar $grupo) use ($servicio) {
            $bloqueo = $servicio->bloqueoCompra($grupo);

            return [
                'codigo' => $grupo->codigo,
                'bloqueo' => $bloqueo,
                'enlace' => $bloqueo ? null : URL::temporarySignedRoute('libros.pedido', now()->addMinutes(self::MINUTOS), ['grupo' => $grupo->id]),
                'pedidos' => $grupo->pedidosLibros()->orderBy('id')->get()->map(fn (PedidoLibros $p) => [
                    'numero' => $p->numero(),
                    'resumen' => $servicio->resumen($p),
                ]),
            ];
        });

        return new Content(
            view: 'mail.acceso-libros',
            text: 'mail.acceso-libros-texto',
            with: ['grupos' => $grupos, 'minutos' => self::MINUTOS],
        );
    }
}
