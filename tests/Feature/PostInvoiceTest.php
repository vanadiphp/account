<?php

declare(strict_types=1);

use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Account\Services\RegisterPaymentService;
use Vanadi\Account\Support\Money;

function seedCompany(): Company
{
    $company = Company::query()->create([
        'name' => 'Demo Co',
        'currency' => 'KES',
        'country_code' => 'KE',
    ]);

    app(ChartInstaller::class)->install($company, 'generic');

    return $company->refresh();
}

it('posts a customer invoice with balanced tax lines', function (): void {
    $company = seedCompany();
    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Acme Ltd',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Widget',
        'list_price' => '1000',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $move = app(InvoiceFactory::class)->draft($company, $partner, [
        ['product' => $product, 'quantity' => 2, 'price_unit' => '1000'],
    ]);

    $posted = app(PostMoveService::class)->post($move);

    expect($posted->state)->toBe(MoveState::Posted)
        ->and($posted->name)->toBe('INV/0001')
        ->and(Money::of((string) $posted->amount_untaxed))->toBe('2000.000000')
        ->and(Money::equals((string) $posted->amount_tax, '320'))->toBeTrue()
        ->and(Money::equals((string) $posted->amount_total, '2320'))->toBeTrue()
        ->and(Money::equals((string) $posted->amount_residual, '2320'))->toBeTrue();

    $debit = $posted->lines->sum(fn ($l) => (float) $l->debit);
    $credit = $posted->lines->sum(fn ($l) => (float) $l->credit);
    expect(round($debit, 2))->toBe(round($credit, 2));
});

it('registers a payment and reduces residual', function (): void {
    $company = seedCompany();
    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Acme Ltd',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Widget',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [
            ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
        ])
    );

    $payment = app(RegisterPaymentService::class)->register($invoice, '50');

    expect($payment->state)->toBe('posted')
        ->and(Money::equals((string) $invoice->fresh()->amount_residual, '66'))->toBeTrue(); // 116 - 50
});

it('posts a credit note reversing receivables', function (): void {
    $company = seedCompany();
    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Acme Ltd',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Widget',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $credit = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [
            ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
        ], MoveType::OutRefund)
    );

    expect($credit->move_type)->toBe(MoveType::OutRefund)
        ->and(Money::equals((string) $credit->amount_total, '116'))->toBeTrue();

    $arLine = $credit->lines->firstWhere('account_id', $company->account_receivable_id);
    expect(Money::equals((string) $arLine->credit, '116'))->toBeTrue();
});
