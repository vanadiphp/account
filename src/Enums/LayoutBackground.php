<?php

declare(strict_types=1);

namespace Vanadi\Account\Enums;

/**
 * Page background on external reports, matching Odoo's layout background.
 */
enum LayoutBackground: string
{
    case Blank = 'blank';
    case Geometric = 'geometric';
    case Demo = 'demo';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Blank => 'Blank',
            self::Geometric => 'Geometric',
            self::Demo => 'Demo logo',
            self::Custom => 'Custom',
        };
    }

    public static function resolve(mixed $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return self::tryFrom((string) $value) ?? self::Blank;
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
}
