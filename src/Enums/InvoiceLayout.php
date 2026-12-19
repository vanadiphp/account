<?php

declare(strict_types=1);

namespace Vanadi\Account\Enums;

/**
 * Company external report layouts, matching Odoo's document layout names.
 * One choice wraps every external report: invoices, credit notes, and bills.
 */
enum InvoiceLayout: string
{
    case Light = 'light';
    case Boxed = 'boxed';
    case Bold = 'bold';
    case Striped = 'striped';
    case Bubble = 'bubble';
    case Wave = 'wave';
    case Folder = 'folder';

    public function label(): string
    {
        return match ($this) {
            self::Light => 'Light',
            self::Boxed => 'Boxed',
            self::Bold => 'Bold',
            self::Striped => 'Striped',
            self::Bubble => 'Bubble',
            self::Wave => 'Wave',
            self::Folder => 'Folder',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Light => 'Logo and tagline, with a thin rule under the header.',
            self::Boxed => 'Bordered lines and a solid color behind the total.',
            self::Bold => 'Thick rules above the table and under the last line.',
            self::Striped => 'Alternating row stripes and a centered footer.',
            self::Bubble => 'Soft circles, a colored table header, and a tinted information block.',
            self::Wave => 'A wave behind the header and footer.',
            self::Folder => 'A folder tab that carries the document title.',
        };
    }

    public static function resolve(mixed $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return self::tryFrom((string) $value) ?? self::Light;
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
    public static function descriptions(): array
    {
        $descriptions = [];

        foreach (self::cases() as $case) {
            $descriptions[$case->value] = $case->description();
        }

        return $descriptions;
    }
}
