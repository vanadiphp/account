<?php

declare(strict_types=1);

namespace Vanadi\Account\Support;

final class Money
{
    public static function scale(): int
    {
        return (int) config('vanadi-account.bcmath_scale', 6);
    }

    public static function decimals(): int
    {
        return (int) config('vanadi-account.decimal_places', 2);
    }

    public static function of(int|float|string $amount): string
    {
        if (is_int($amount)) {
            return sprintf('%d', $amount);
        }

        if (is_float($amount)) {
            return self::round((string) $amount);
        }

        $amount = trim($amount);

        if ($amount === '' || ! is_numeric($amount)) {
            return '0';
        }

        return $amount;
    }

    public static function add(string $a, string $b): string
    {
        return bcadd(self::of($a), self::of($b), self::scale());
    }

    public static function sub(string $a, string $b): string
    {
        return bcsub(self::of($a), self::of($b), self::scale());
    }

    public static function mul(string $a, string $b): string
    {
        return bcmul(self::of($a), self::of($b), self::scale());
    }

    public static function div(string $a, string $b): string
    {
        return bcdiv(self::of($a), self::of($b), self::scale());
    }

    public static function round(string $amount, ?int $decimals = null): string
    {
        $decimals ??= self::decimals();
        $factor = bcpow('10', (string) $decimals, 0);
        $scaled = bcmul(self::of($amount), $factor, self::scale() + 2);
        $sign = bccomp($scaled, '0', self::scale()) < 0 ? -1 : 1;
        $abs = $sign < 0 ? bcmul($scaled, '-1', self::scale() + 2) : $scaled;
        $intPart = bcdiv($abs, '1', 0);
        $frac = bcsub($abs, $intPart, self::scale() + 2);

        if (bccomp($frac, '0.5', self::scale() + 2) >= 0) {
            $intPart = bcadd($intPart, '1', 0);
        }

        $rounded = bcdiv($intPart, $factor, $decimals);

        return $sign < 0 ? bcmul($rounded, '-1', $decimals) : $rounded;
    }

    public static function neg(string $amount): string
    {
        return bcmul(self::of($amount), '-1', self::scale());
    }

    public static function isZero(string $amount): bool
    {
        return bccomp(self::round($amount), '0', self::decimals()) === 0;
    }

    public static function equals(string $a, string $b): bool
    {
        return bccomp(self::round($a), self::round($b), self::decimals()) === 0;
    }

    public static function compare(string $a, string $b): int
    {
        return bccomp(self::round($a), self::round($b), self::decimals());
    }
}
