<?php

declare(strict_types=1);

namespace Vanadi\Account\Enums;

/**
 * What the invoice form and list show. Posted moves also track payment.
 */
enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Posted = 'posted';
    case Partial = 'partial';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Posted => 'Posted',
            self::Partial => 'Partially paid',
            self::Paid => 'Paid',
            self::Cancelled => 'Cancelled',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Posted => 'info',
            self::Partial => 'primary',
            self::Paid => 'success',
            self::Cancelled => 'danger',
        };
    }

    /**
     * Position on the Draft → Posted → Paid tracker. Cancelled sits off the track.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Draft => 0,
            self::Posted => 1,
            self::Partial, self::Paid => 2,
            self::Cancelled => -1,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function colors(): array
    {
        $colors = [];

        foreach (self::cases() as $case) {
            $colors[$case->value] = $case->color();
        }

        return $colors;
    }
}
