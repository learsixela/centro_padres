<?php

namespace App\Enums;

enum MedioPago: string
{
    case Efectivo = 'efectivo';
    case PosDebito = 'pos_debito';
    case PosCredito = 'pos_credito';
    case Transferencia = 'transferencia';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Efectivo => 'Efectivo',
            self::PosDebito => 'POS débito',
            self::PosCredito => 'POS crédito',
            self::Transferencia => 'Transferencia',
        };
    }

    /** POS exige voucher; transferencia, número de operación. */
    public function requiereComprobante(): bool
    {
        return $this !== self::Efectivo;
    }

    public function esPos(): bool
    {
        return $this === self::PosDebito || $this === self::PosCredito;
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $m) => [$m->value => $m->etiqueta()])->all();
    }
}
