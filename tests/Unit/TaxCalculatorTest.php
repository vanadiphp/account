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

it('applies a percent discount before computing tax', function (): void {
    $tax = new Tax([
        'name' => 'VAT 16%',
        'amount_type' => TaxAmountType::Percent,
        'amount' => '16',
        'price_include' => false,
    ]);

    $result = (new TaxCalculator)->compute('100', '1', '10', [$tax]);

    expect($result['untaxed'])->toBe('90.00')
        ->and($result['tax'])->toBe('14.40')
        ->and($result['total'])->toBe('104.40');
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

it('treats product prices as tax inclusive when the company setting is on', function (): void {
    $tax = new Tax([
        'name' => 'VAT 16%',
        'amount_type' => TaxAmountType::Percent,
        'amount' => '16',
        'price_include' => false,
    ]);

    $result = (new TaxCalculator)->compute('116', '1', '0', [$tax], true);

    expect($result['untaxed'])->toBe('100.00')
        ->and($result['tax'])->toBe('16.00')
        ->and($result['total'])->toBe('116.00');
});

it('keeps tax-included taxes inclusive when the company setting is exclusive', function (): void {
    $tax = new Tax([
        'name' => 'VAT 16%',
        'amount_type' => TaxAmountType::Percent,
        'amount' => '16',
        'price_include' => true,
    ]);

    $result = (new TaxCalculator)->compute('116', '1', '0', [$tax], false);

    expect($result['untaxed'])->toBe('100.00')
        ->and($result['tax'])->toBe('16.00')
        ->and($result['total'])->toBe('116.00');
});

it('does not extract a base when inclusive pricing has no taxes', function (): void {
    $result = (new TaxCalculator)->compute('100', '1', '0', [], true);

    expect($result['untaxed'])->toBe('100.00')
        ->and($result['tax'])->toBe('0.00')
        ->and($result['total'])->toBe('100.00');
});

it('adds a fixed tax on top of an inclusive company price', function (): void {
    $tax = new Tax([
        'name' => 'Stamp',
        'amount_type' => TaxAmountType::Fixed,
        'amount' => '10',
        'price_include' => false,
    ]);

    $result = (new TaxCalculator)->compute('100', '1', '0', [$tax], true);

    expect($result['untaxed'])->toBe('100.00')
        ->and($result['tax'])->toBe('10.00')
        ->and($result['total'])->toBe('110.00');
});

it('extracts only included percent taxes when mixed taxes are present', function (): void {
    $included = new Tax([
        'name' => 'VAT 16%',
        'amount_type' => TaxAmountType::Percent,
        'amount' => '16',
        'price_include' => true,
    ]);
    $exclusive = new Tax([
        'name' => 'Levy 5%',
        'amount_type' => TaxAmountType::Percent,
        'amount' => '5',
        'price_include' => false,
    ]);

    $result = (new TaxCalculator)->compute('116', '1', '0', [$included, $exclusive]);

    expect($result['untaxed'])->toBe('100.00')
        ->and($result['tax'])->toBe('21.00')
        ->and($result['total'])->toBe('121.00');
});
