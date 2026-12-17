<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Vanadi\Account\Enums\JournalType;
use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Journal;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;

it('drafts a vendor bill using standard price when price_unit is omitted', function (): void {
    $company = Company::query()->create(['name' => 'Buy Co', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Supplier',
        'is_vendor' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Part',
        'standard_price' => '250',
        'purchase_tax_id' => $company->default_purchase_tax_id,
        'expense_account_id' => $company->expense_account_id,
    ]);

    $move = app(InvoiceFactory::class)->draft(
        $company,
        $partner,
        [['product' => $product, 'quantity' => 3]],
        MoveType::InInvoice,
        date: '2026-01-15',
    );

    expect($move->move_type)->toBe(MoveType::InInvoice)
        ->and($move->state)->toBe(MoveState::Draft)
        ->and($move->date->toDateString())->toBe('2026-01-15')
        ->and($move->lines)->toHaveCount(1)
        ->and((string) $move->lines->first()->price_unit)->toBe('250.000000');
});

it('uses an explicit sale journal when provided', function (): void {
    $company = Company::query()->create(['name' => 'J Co', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $extraJournal = Journal::query()->create([
        'company_id' => $company->id,
        'code' => 'INV2',
        'name' => 'Alt Invoices',
        'type' => JournalType::Sale,
        'sequence_prefix' => 'ALT/',
        'sequence_next' => 1,
    ]);

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'C', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'W',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $move = app(InvoiceFactory::class)->draft(
        $company,
        $partner,
        [['product' => $product]],
        journal: $extraJournal,
    );

    expect($move->journal_id)->toBe($extraJournal->id);
});

it('rejects reverse on a draft invoice', function (): void {
    $company = Company::query()->create(['name' => 'Demo', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'C', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'W',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $draft = app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]]);

    app(InvoiceFactory::class)->reverse($draft);
})->throws(RuntimeException::class, 'Only posted moves can be reversed.');

it('rejects reverse on unsupported move types', function (): void {
    $company = Company::query()->create(['name' => 'Demo', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'C', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'W',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $refund = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]])
    );
    $credit = app(InvoiceFactory::class)->reverse($refund);
    app(PostMoveService::class)->post($credit);

    app(InvoiceFactory::class)->reverse($credit->refresh());
})->throws(RuntimeException::class, 'Can only reverse customer invoices or vendor bills.');

it('copies etims original invoice number onto credit notes when columns exist', function (): void {
    $company = Company::query()->create(['name' => 'Demo', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $movesTable = config('vanadi-account.table_prefix', 'vanadi_').'moves';
    Schema::table($movesTable, function (Blueprint $table) use ($movesTable): void {
        if (! Schema::hasColumn($movesTable, 'etims_invc_no')) {
            $table->string('etims_invc_no')->nullable();
        }
        if (! Schema::hasColumn($movesTable, 'etims_org_invc_no')) {
            $table->string('etims_org_invc_no')->nullable();
        }
    });

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'C', 'is_customer' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'W',
        'list_price' => '10',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $invoice = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]])
    );
    $invoice->forceFill(['etims_invc_no' => 'OSC-100'])->save();

    $credit = app(InvoiceFactory::class)->reverse($invoice->refresh());

    expect($credit->etims_org_invc_no)->toBe('OSC-100');
});

it('reverses a posted vendor bill into in_refund', function (): void {
    $company = Company::query()->create(['name' => 'Vendor', 'currency' => 'KES']);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create(['company_id' => $company->id, 'name' => 'S', 'is_vendor' => true]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Part',
        'standard_price' => '50',
        'purchase_tax_id' => $company->default_purchase_tax_id,
        'expense_account_id' => $company->expense_account_id,
    ]);

    $bill = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [['product' => $product]], MoveType::InInvoice)
    );

    $refund = app(InvoiceFactory::class)->reverse($bill);

    expect($refund->move_type)->toBe(MoveType::InRefund)
        ->and($refund->reversed_entry_id)->toBe($bill->id)
        ->and($refund->ref)->toContain('Reversal');
});
