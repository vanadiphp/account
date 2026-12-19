<?php

declare(strict_types=1);

namespace Vanadi\Account\Enums;

/**
 * Google fonts offered on the document layout page.
 */
enum ReportFont: string
{
    case Lato = 'Lato';
    case Roboto = 'Roboto';
    case OpenSans = 'Open Sans';
    case Montserrat = 'Montserrat';
    case Oswald = 'Oswald';
    case Raleway = 'Raleway';
    case Poppins = 'Poppins';
    case Tajawal = 'Tajawal';

    public function genericFamily(): string
    {
        return 'sans-serif';
    }

    public function optionHtml(): string
    {
        return '<span style="font-family: \''.e($this->value).'\', '.$this->genericFamily().'">'.e($this->value).'</span>';
    }

    public static function stylesheetHref(): string
    {
        $families = array_map(
            fn (self $font): string => 'family='.str_replace('%20', '+', rawurlencode($font->value)).':wght@400;600;700',
            self::cases(),
        );

        return 'https://fonts.googleapis.com/css2?'.implode('&', $families).'&display=swap';
    }

    public static function resolve(mixed $value): string
    {
        $value = trim((string) $value);

        foreach (self::cases() as $case) {
            if ($case->value === $value) {
                return $case->value;
            }
        }

        return self::Lato->value;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->optionHtml();
        }

        return $options;
    }
}
