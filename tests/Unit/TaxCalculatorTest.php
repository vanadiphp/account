<?php

declare(strict_types=1);

use Vanadi\Account\Enums\TaxAmountType;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Services\TaxCalculator;

it('computes exclusive percent tax', function (): void {
    $tax = new Tax([
        'name' => 'VAT 16%',
        'amount_type' => TaxAmountType::Percent,
        'amount' => '16',
        'price_include' => false,
    ]);

    $result = (new TaxCalculator)->compute('100', '2', '0', [$tax]);

    expect($result['untaxed'])->toBe('200.00')
        ->and($result['tax'])->toBe('32.00')
        ->and($result['total'])->toBe('232.00');
});

it('extracts base from price-included tax', function (): void {
    $tax = new Tax([
        'name' => 'VAT 16%',
        'amount_type' => TaxAmountType::Percent,
        'amount' => '16',
        'price_include' => true,
    ]);

    $result = (new TaxCalculator)->compute('116', '1', '0', [$tax]);

    expect($result['untaxed'])->toBe('100.00')
        ->and($result['tax'])->toBe('16.00')
        ->and($result['total'])->toBe('116.00');
});
