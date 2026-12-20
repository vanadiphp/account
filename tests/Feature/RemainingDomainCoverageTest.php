<?php

declare(strict_types=1);

use Coolsam\Chatter\Services\ChatterService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Vanadi\Account\AccountServiceProvider;
use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Enums\JournalType;
use Vanadi\Account\Enums\LayoutBackground;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Enums\TaxAmountType;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Journal;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\MoveLine;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Reports\ReportDocument;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\InvoiceLinePreview;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Account\Support\DocumentLayoutSettings;

it('covers remaining report, layout, chart, and chatter branches', function (): void {
    $company = Company::query()->create([
        'name' => 'Coverage Traders',
        'currency' => 'KES',
        'country_code' => 'KE',
    ]);

    Journal::query()->create([
        'company_id' => $company->id,
        'code' => 'BNK',
        'name' => 'Bank',
        'type' => JournalType::Bank,
        'sequence_prefix' => 'BNK/',
        'sequence_next' => 1,
        'default_account_id' => null,
    ]);

    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    expect(Journal::query()->where('company_id', $company->id)->where('code', 'BNK')->value('default_account_id'))
        ->not->toBeNull();

    if (! Schema::hasColumn('vanadi_partners', 'kra_pin')) {
        Schema::table('vanadi_partners', function ($table): void {
            $table->string('kra_pin')->nullable();
        });
    }

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer Ltd',
        'email' => 'buyer@example.com',
        'kra_pin' => 'P051234567A',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Widget',
        'default_code' => 'WID',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);

    $invoice = app(InvoiceFactory::class)->draft($company, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
    ]);
    $invoice->forceFill(['invoice_date_due' => '2026-12-31'])->save();

    $posted = app(PostMoveService::class)->post($invoice->fresh());
    MoveLine::query()->create([
        'move_id' => $posted->id,
        'company_id' => $company->id,
        'display_type' => DisplayType::LineSection,
        'name' => 'Section',
        'sequence' => 0,
    ]);
    $html = ReportDocument::renderInvoice($posted->fresh(['company', 'partner', 'lines.product', 'lines.taxes']));

    expect($html)->toContain('buyer@example.com')
        ->and($html)->toContain('PIN P051234567A')
        ->and($html)->toContain('Due Date')
        ->and($html)->toContain('[WID]');

    $vatPartner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'VAT Buyer',
        'vat' => 'VAT-99',
        'is_customer' => true,
    ]);
    $vatInvoice = app(InvoiceFactory::class)->draft($company, $vatPartner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '50'],
    ]);

    expect(ReportDocument::renderInvoice($vatInvoice->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
        ->toContain('Tax ID VAT-99');

    $fixed = Tax::query()->create([
        'company_id' => $company->id,
        'name' => 'Stamp duty',
        'amount_type' => TaxAmountType::Fixed,
        'amount' => '10',
        'type_tax_use' => 'sale',
        'invoice_account_id' => $company->default_sale_tax_id ? Tax::query()->find($company->default_sale_tax_id)?->invoice_account_id : null,
    ]);
    $posted->lines->firstWhere('display_type', DisplayType::Product)?->taxes()->sync([$fixed->id]);

    expect(ReportDocument::renderInvoice($posted->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
        ->toContain('Stamp duty');

    $this->app->instance(InvoiceLinePreview::class, new class
    {
        public function document(Move $move): array
        {
            return [
                'rows' => [],
                'untaxed' => '0',
                'tax' => '0',
                'total' => '0',
                'residual' => '0',
            ];
        }
    });

    expect(ReportDocument::renderInvoice($posted->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
        ->toContain('TAX INVOICE');

    $this->app->forgetInstance(InvoiceLinePreview::class);

    view()->addNamespace('vanadi-etims', sys_get_temp_dir());
    $receipt = sys_get_temp_dir().'/receipt.blade.php';
    file_put_contents($receipt, 'ETIMS-RECEIPT');

    expect(ReportDocument::renderInvoice($posted->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
        ->toContain('ETIMS-RECEIPT');

    @unlink($receipt);

    $settings = DocumentLayoutSettings::fromCompany($company);
    $form = $settings->toFormState();

    expect($form)->toHaveKey('invoice_layout')
        ->and(LayoutBackground::resolve(LayoutBackground::Geometric))->toBe(LayoutBackground::Geometric)
        ->and($settings->contrast('#fff'))->toBe('#000000')
        ->and(DocumentLayoutSettings::dimension('nope', 10, 1, 20))->toBe(10)
        ->and(DocumentLayoutSettings::storedPath(['vanadi/logo.png']))->toBe('vanadi/logo.png')
        ->and(DocumentLayoutSettings::storedPath(12))->toBeNull()
        ->and(DocumentLayoutSettings::fromForm([
            'logo_path' => ['vanadi/logo.png'],
            'layout_background_image' => '',
        ], $company)->logoPath)->toBe('vanadi/logo.png');

    $company->forceFill([
        'logo_path' => 'https://cdn.example.com/logo.png',
        'layout_background_image' => 'data:image/png;base64,abc',
    ])->save();

    $remote = DocumentLayoutSettings::fromCompany($company->fresh());

    expect($remote->logoUrl())->toBe('https://cdn.example.com/logo.png')
        ->and($remote->backgroundUrl())->toBe('data:image/png;base64,abc');

    Storage::shouldReceive('disk')->with('public')->andThrow(new RuntimeException('disk missing'));
    $company->forceFill(['logo_path' => 'vanadi/missing.png'])->save();

    expect(DocumentLayoutSettings::fromCompany($company->fresh())->logoUrl())->toBeNull();

    (new AccountServiceProvider($this->app))->packageBooted();

    require_once __DIR__.'/../Stubs/chatter-service.php';
    $this->app->singleton(ChatterService::class, fn (): ChatterService => new ChatterService);
    (new AccountServiceProvider($this->app))->packageBooted();

    $service = app(ChatterService::class);
    $move = Move::query()->create([
        'company_id' => $company->id,
        'journal_id' => $company->journals()->first()->id,
        'move_type' => MoveType::Entry,
        'name' => 'MISC/COVER',
        'date' => now()->toDateString(),
        'currency' => 'KES',
    ]);
    $move->forceFill(['name' => 'MISC/COVER-2'])->save();

    expect($service->events)->not->toBeEmpty();
});
