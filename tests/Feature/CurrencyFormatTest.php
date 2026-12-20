<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Vanadi\Account\Models\Currency;
use Vanadi\Account\Services\WorldCatalogSeeder;
use Vanadi\Account\Support\CurrencyFormat;

it('formats amounts with the seeded symbol, position, and decimal places', function (): void {
    app(WorldCatalogSeeder::class)->seed();

    Currency::query()->where('code', 'EUR')->update([
        'symbol' => '€',
        'symbol_position' => 'after',
        'decimal_places' => 2,
    ]);
    Currency::query()->create([
        'code' => 'JPY',
        'name' => 'Yen',
        'symbol' => '¥',
        'symbol_position' => 'before',
        'decimal_places' => 0,
        'active' => false,
    ]);
    Currency::query()->where('code', 'USD')->update(['symbol' => '']);

    expect(CurrencyFormat::format('1234.5', 'KES'))->toBe('Ksh 1,234.50')
        ->and(CurrencyFormat::format('1234.5', 'eur'))->toBe('1,234.50 €')
        ->and(CurrencyFormat::format('1234.5', 'JPY'))->toBe('¥ 1,235')
        ->and(CurrencyFormat::format('1234.5', 'USD'))->toBe('USD 1,234.50')
        ->and(CurrencyFormat::format('1234.5', 'GBP'))->toBe('1,234.50 GBP')
        ->and(CurrencyFormat::format('1234.5', ''))->toBe('1,234.50');
});

it('falls back to the currency code when formatting columns are unavailable', function (): void {
    Schema::table((new Currency)->getTable(), function ($table): void {
        $table->dropColumn('symbol');
    });

    expect(CurrencyFormat::format('10', 'KES'))->toBe('10.00 KES');

    Schema::dropIfExists((new Currency)->getTable());

    expect(CurrencyFormat::format('10', 'KES'))->toBe('10.00 KES');
});
