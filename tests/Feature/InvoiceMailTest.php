<?php

declare(strict_types=1);

use Vanadi\Account\Mail\InvoiceMail;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;

it('builds invoice mail envelope and html content from a posted move', function (): void {
    $company = Company::query()->create(['name' => 'Mail Co', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'Buyer', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Item',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    /** @var Move $invoice */
    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product, 'quantity' => 1, 'price_unit' => '100']])
    );

    $mailable = new InvoiceMail($invoice);
    $envelope = $mailable->envelope();
    $content = $mailable->content();

    expect($envelope->subject)->toBe('Invoice '.$invoice->name)
        ->and($content->htmlString)->toContain($invoice->name)
        ->and($content->htmlString)->toContain('KES');
});

it('uses move id in subject when name is empty', function (): void {
    $move = new Move(['name' => null, 'amount_total' => '99.50', 'currency' => 'USD']);

    $mailable = new InvoiceMail($move);
    $envelope = $mailable->envelope();

    expect($envelope->subject)->toBe('Invoice #'.$move->id);
});
