<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\MoveLine;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\InvoiceLinePreview;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Account\Support\Money;

function taxSettingsCompany(): Company
{
    $company = Company::query()->create([
        'name' => 'Tax Settings Co',
        'currency' => 'KES',
        'country_code' => 'KE',
    ]);

    app(ChartInstaller::class)->install($company, 'generic');

    return $company->refresh();
}

it('defaults new product taxes from the company', function (): void {
    $company = taxSettingsCompany();

    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Defaulted widget',
        'list_price' => '100',
    ]);

    expect($product->sale_tax_id)->toBe($company->default_sale_tax_id)
        ->and($product->purchase_tax_id)->toBe($company->default_purchase_tax_id);
});

it('keeps an explicit empty product tax', function (): void {
    $company = taxSettingsCompany();

    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Untaxed widget',
        'list_price' => '100',
        'sale_tax_id' => null,
        'purchase_tax_id' => null,
    ]);

    expect($product->sale_tax_id)->toBeNull()
        ->and($product->purchase_tax_id)->toBeNull();
});

it('skips product tax defaults when the company is missing', function (): void {
    $product = Product::query()->create([
        'company_id' => 999999,
        'name' => 'Orphan widget',
        'list_price' => '10',
    ]);

    expect($product->sale_tax_id)->toBeNull()
        ->and($product->purchase_tax_id)->toBeNull();
});

it('treats missing company price inclusion as exclusive', function (): void {
    $company = taxSettingsCompany();

    expect($company->pricesIncludeTax())->toBeFalse();

    Schema::table($company->getTable(), function ($table): void {
        $table->dropColumn('prices_include_tax');
    });

    expect($company->fresh()->pricesIncludeTax())->toBeFalse();

    Schema::table($company->getTable(), function ($table): void {
        $table->boolean('prices_include_tax')->default(false);
    });
});

it('posts and previews tax-inclusive product prices', function (): void {
    $company = taxSettingsCompany();
    $company->forceFill(['prices_include_tax' => true])->save();
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Inclusive Buyer',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Inclusive widget',
        'list_price' => '116',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $draft = app(InvoiceFactory::class)->draft($company, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '116'],
    ]);

    $quoted = app(InvoiceLinePreview::class)->document($draft);
    $posted = app(PostMoveService::class)->post($draft->fresh());

    expect($company->pricesIncludeTax())->toBeTrue()
        ->and(Money::equals($quoted['untaxed'], '100'))->toBeTrue()
        ->and(Money::equals($quoted['tax'], '16'))->toBeTrue()
        ->and(Money::equals($quoted['total'], '116'))->toBeTrue()
        ->and(Money::equals((string) $posted->amount_untaxed, '100'))->toBeTrue()
        ->and(Money::equals((string) $posted->amount_tax, '16'))->toBeTrue()
        ->and(Money::equals((string) $posted->amount_total, '116'))->toBeTrue();
});

it('falls back to the company default sale tax when the product has none', function (): void {
    $company = taxSettingsCompany();
    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Fallback Buyer',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'No sale tax widget',
        'list_price' => '100',
        'sale_tax_id' => null,
        'income_account_id' => $company->income_account_id,
    ]);

    $invoice = app(InvoiceFactory::class)->draft($company, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100', 'taxes' => []],
    ]);
    foreach ($invoice->lines as $line) {
        $line->taxes()->sync([]);
    }

    $posted = app(PostMoveService::class)->post($invoice->fresh());

    expect($posted->isPosted())->toBeTrue()
        ->and($posted->lines->firstWhere('display_type', DisplayType::Tax))->not->toBeNull()
        ->and(Money::equals((string) $posted->amount_tax, '16'))->toBeTrue();
});

it('quotes a company-only line with inclusive prices', function (): void {
    $company = taxSettingsCompany();
    $company->forceFill(['prices_include_tax' => true])->save();

    $line = new MoveLine([
        'company_id' => $company->id,
        'quantity' => 1,
        'price_unit' => '116',
        'discount' => 0,
    ]);

    $quoted = app(InvoiceLinePreview::class)->quote($line, MoveType::OutInvoice);

    expect(Money::equals($quoted['total'], '116'))->toBeTrue()
        ->and(Money::equals($quoted['untaxed'], '100'))->toBeTrue();
});
