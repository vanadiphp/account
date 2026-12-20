<?php

declare(strict_types=1);

namespace Vanadi\Account\Support;

use Illuminate\Support\Facades\Schema;
use Vanadi\Account\Models\Currency;

final class CurrencyFormat
{
    public static function format(string|int|float $amount, ?string $code): string
    {
        $code = strtoupper(trim((string) $code));
        $currency = self::find($code);
        $decimals = $currency !== null ? (int) $currency->decimal_places : 2;
        $formatted = number_format((float) $amount, $decimals);

        if ($code === '') {
            return $formatted;
        }

        if ($currency === null) {
            return $formatted.' '.$code;
        }

        $symbol = filled($currency->symbol) ? (string) $currency->symbol : $code;

        return $currency->symbol_position === 'after'
            ? $formatted.' '.$symbol
            : $symbol.' '.$formatted;
    }

    private static function find(string $code): ?Currency
    {
        if ($code === '') {
            return null;
        }

        $table = (new Currency)->getTable();

        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'symbol')) {
            return null;
        }

        return Currency::query()->where('code', $code)->first();
    }
}
