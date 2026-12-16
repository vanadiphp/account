<?php

declare(strict_types=1);

namespace Vanadi\Account\Enums;

enum MoveType: string
{
    case Entry = 'entry';
    case OutInvoice = 'out_invoice';
    case OutRefund = 'out_refund';
    case InInvoice = 'in_invoice';
    case InRefund = 'in_refund';

    public function isInvoice(): bool
    {
        return $this !== self::Entry;
    }

    public function isOutbound(): bool
    {
        return match ($this) {
            self::OutInvoice, self::OutRefund => true,
            default => false,
        };
    }

    public function isRefund(): bool
    {
        return match ($this) {
            self::OutRefund, self::InRefund => true,
            default => false,
        };
    }
}
