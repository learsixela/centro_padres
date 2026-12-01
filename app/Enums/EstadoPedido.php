<?php

namespace App\Enums;

enum EstadoPedido: string
{
    case PendientePago = 'pendiente_pago';
    case Pagado = 'pagado';
    case Entregado = 'entregado';
    case Anulado = 'anulado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PendientePago => 'Pendiente de pago',
            self::Pagado => 'Pagado',
            self::Entregado => 'Entregado',
            self::Anulado => 'Anulado',
        };
    }

    /** Estados de un pedido vigente (para duplicados y consolidado). */
    public static function vigentes(): array
    {
        return [self::PendientePago, self::Pagado, self::Entregado];
    }
}
