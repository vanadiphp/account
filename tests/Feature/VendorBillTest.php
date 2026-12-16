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

it('posts a vendor bill with payable and expense lines', function (): void {
    $company = Company::query()->create([
        'name' => 'Demo Co',
        'currency' => 'KES',
    ]);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Supplier Ltd',
        'is_supplier' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Supplies',
        'list_price' => '100',
        'standard_price' => '100',
        'purchase_tax_id' => $company->default_purchase_tax_id,
        'expense_account_id' => $company->expense_account_id,
    ]);

    $bill = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [
            ['product' => $product, 'quantity' => 2, 'price_unit' => '100'],
        ], MoveType::InInvoice)
    );

    expect($bill->state)->toBe(MoveState::Posted)
        ->and($bill->move_type)->toBe(MoveType::InInvoice)
        ->and($bill->name)->toStartWith('BILL/')
        ->and(Money::equals((string) $bill->amount_total, '232'))->toBeTrue();

    $apLine = $bill->lines->firstWhere('account_id', $company->account_payable_id);
    expect($apLine)->not->toBeNull()
        ->and(Money::equals((string) $apLine->credit, '232'))->toBeTrue();

    $expenseLine = $bill->lines->firstWhere('account_id', $company->expense_account_id);
    expect($expenseLine)->not->toBeNull()
        ->and(Money::equals((string) $expenseLine->debit, '200'))->toBeTrue();
});

it('registers an outbound payment against a vendor bill residual', function (): void {
    $company = Company::query()->create([
        'name' => 'Demo Co',
        'currency' => 'KES',
    ]);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Supplier Ltd',
        'is_supplier' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Supplies',
        'standard_price' => '100',
        'purchase_tax_id' => $company->default_purchase_tax_id,
        'expense_account_id' => $company->expense_account_id,
    ]);

    $bill = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [
            ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
        ], MoveType::InInvoice)
    );

    $payment = app(RegisterPaymentService::class)->register($bill, '50');

    expect($payment->payment_type)->toBe('outbound')
        ->and(Money::equals((string) $bill->fresh()->amount_residual, '66'))->toBeTrue();
});
