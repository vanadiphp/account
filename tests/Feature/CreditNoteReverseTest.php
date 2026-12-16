<?php

declare(strict_types=1);

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;

it('drafts a credit note linked to the reversed invoice', function (): void {
    $company = Company::query()->create(['name' => 'Demo', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Acme',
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

    $credit = app(InvoiceFactory::class)->reverse($invoice);
    $posted = app(PostMoveService::class)->post($credit);

    expect($credit->move_type)->toBe(MoveType::OutRefund)
        ->and($credit->reversed_entry_id)->toBe($invoice->id)
        ->and($posted->state->value)->toBe('posted');
});
