<?php

declare(strict_types=1);

use Vanadi\Account\Enums\InvoiceLayout;
use Vanadi\Account\Enums\InvoiceStatus;
use Vanadi\Account\Enums\LayoutBackground;
use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Enums\ReportFont;
use Vanadi\Account\Filament\Pages\ConfigureDocumentLayout;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\MoveLine;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Reports\ReportDocument;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\InvoiceLinePreview;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Account\Services\RegisterPaymentService;
use Vanadi\Account\Support\DocumentLayoutSettings;
use Vanadi\Account\Support\InvoiceGridLines;
use Vanadi\Account\Support\Money;

function presentationCompany(): Company
{
    $company = Company::query()->create([
        'name' => 'Demo Co',
        'currency' => 'KES',
        'country_code' => 'KE',
    ]);

    app(ChartInstaller::class)->install($company, 'generic');

    return $company->refresh();
}

it('normalises grid line state from the product column', function (): void {
    expect(InvoiceGridLines::rows([
        'line-1' => ['product' => 5, 'quantity' => 2, 'price_unit' => '10', 'name' => 'Desk'],
        ['product' => '', 'quantity' => 1],
        'skip' => 'nope',
    ]))->toBe([
        [
            'product_id' => 5,
            'quantity' => 2,
            'price_unit' => '10',
            'discount' => 0,
            'name' => 'Desk',
        ],
    ]);

    expect(InvoiceGridLines::rows([
        ['product_id' => 9],
    ]))->toBe([[
        'product_id' => 9,
        'quantity' => 1,
        'price_unit' => 0,
        'discount' => 0,
        'name' => null,
    ]]);
});

it('resolves invoice themes and stores the company choice', function (): void {
    expect(InvoiceLayout::resolve('nope'))->toBe(InvoiceLayout::Light)
        ->and(InvoiceLayout::resolve(InvoiceLayout::Bold))->toBe(InvoiceLayout::Bold)
        ->and(InvoiceLayout::options())->toHaveKey('folder')
        ->and(InvoiceLayout::descriptions())->toHaveKey('wave');

    foreach (InvoiceStatus::cases() as $status) {
        expect($status->label())->not->toBeEmpty()
            ->and($status->color())->not->toBeEmpty()
            ->and($status->rank())->toBeGreaterThanOrEqual(-1);
    }

    expect(InvoiceStatus::options())->toHaveKey('partial')
        ->and(InvoiceStatus::colors()['paid'])->toBe('success');

    $company = Company::query()->create(['name' => 'Theme Co', 'currency' => 'KES']);

    expect($company->fresh()->documentLayout())->toBe(InvoiceLayout::Light);

    $company->forceFill(['invoice_layout' => InvoiceLayout::Wave->value])->save();

    expect($company->fresh()->documentLayout())->toBe(InvoiceLayout::Wave);

    $settings = DocumentLayoutSettings::fromCompany(null)->withCompanyName('Theme Co');

    expect($settings->primaryColor)->toBe('#F1511B')
        ->and($settings->secondaryColor)->toBe('#286291')
        ->and($settings->font)->toBe(ReportFont::Lato->value)
        ->and($settings->background)->toBe(LayoutBackground::Blank)
        ->and($settings->detailsBlock())->toBe('Theme Co')
        ->and(DocumentLayoutSettings::hex('nope', '#000000'))->toBe('#000000')
        ->and(DocumentLayoutSettings::hex('714B67', '#000000'))->toBe('#714B67')
        ->and(ReportFont::resolve('Comic Sans'))->toBe('Lato')
        ->and(ReportFont::resolve('Roboto'))->toBe('Roboto')
        ->and(ReportFont::options())->toHaveKey('Roboto')->toHaveKey('Raleway')->toHaveKey('Poppins')->toHaveKey('Tajawal')
        ->and(ReportFont::stylesheetHref())->toContain('family=Roboto')->toContain('family=Poppins')
        ->and(LayoutBackground::resolve('geometric'))->toBe(LayoutBackground::Geometric)
        ->and(LayoutBackground::options())->toHaveKey('geometric')->toHaveKey('demo')
        ->and(LayoutBackground::resolve('demo'))->toBe(LayoutBackground::Demo);

    $company->forceFill([
        'primary_color' => '#112233',
        'secondary_color' => '#abcdef',
        'report_font' => ReportFont::Montserrat->value,
        'report_header' => 'Kenya traders',
        'company_details' => "Moi Avenue\nNairobi",
        'layout_background' => LayoutBackground::Demo->value,
    ])->save();

    $stored = $company->fresh()->documentSettings();

    $page = new ConfigureDocumentLayout;
    $page->companyId = $company->id;
    $page->data = [
        'invoice_layout' => 'bubble',
        'primary_color' => '#445566',
        'secondary_color' => '#778899',
        'report_font' => ReportFont::Poppins->value,
        'report_header' => 'Fresh tagline',
        'report_footer' => 'Pay within 30 days',
        'company_details' => "River Road\nNairobi",
        'logo_path' => 'vanadi/company-logos/logo.png',
        'logo_width' => 210,
        'logo_height' => 64,
        'layout_background' => LayoutBackground::Custom->value,
        'layout_background_image' => 'vanadi/report-backgrounds/paper.png',
    ];

    expect($page->persist())->toBeTrue();

    $saved = $company->fresh();

    expect($saved)->not->toBeNull()
        ->and($saved->primary_color)->toBe('#445566')
        ->and($saved->secondary_color)->toBe('#778899')
        ->and($saved->report_font)->toBe('Poppins')
        ->and($saved->invoice_layout)->toBe('bubble')
        ->and($saved->report_header)->toBe('Fresh tagline')
        ->and($saved->report_footer)->toBe('Pay within 30 days')
        ->and($saved->company_details)->toBe("River Road\nNairobi")
        ->and($saved->logo_path)->toBe('vanadi/company-logos/logo.png')
        ->and($saved->logo_width)->toBe(210)
        ->and($saved->logo_height)->toBe(64)
        ->and($saved->layout_background)->toBe('custom')
        ->and($saved->layout_background_image)->toBe('vanadi/report-backgrounds/paper.png');

    $withLogo = DocumentLayoutSettings::fromCompany($saved);
    $logoHtml = ReportDocument::renderSample($withLogo);

    expect($withLogo->logoUrl())->toContain('vanadi/company-logos/logo.png')
        ->and($logoHtml)->toContain('o_company_logo')
        ->and($logoHtml)->toContain('width: 210px; height: 64px;')
        ->and($logoHtml)->toContain('vanadi/company-logos/logo.png')
        ->and($logoHtml)->toContain('vanadi/report-backgrounds/paper.png');

    expect($stored->primaryColor)->toBe('#112233')
        ->and($stored->font)->toBe('Montserrat')
        ->and($stored->tagline)->toBe('Kenya traders')
        ->and($stored->detailsBlock())->toBe("Moi Avenue\nNairobi")
        ->and($stored->background)->toBe(LayoutBackground::Demo)
        ->and($stored->backgroundClass())->toBe('o_layout_bg_demo')
        ->and($stored->contrast('#ffffff'))->toBe('#000000')
        ->and($stored->contrast('#111111'))->toBe('#ffffff');
});

it('tracks draft, posted, partial, paid, and cancelled invoices', function (): void {
    $company = presentationCompany();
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

    $draft = app(InvoiceFactory::class)->draft($company, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
    ]);

    expect($draft->documentStatus())->toBe(InvoiceStatus::Draft);

    $posted = app(PostMoveService::class)->post($draft);

    expect($posted->documentStatus())->toBe(InvoiceStatus::Posted);

    app(RegisterPaymentService::class)->register($posted, '50');

    expect($posted->fresh()->documentStatus())->toBe(InvoiceStatus::Partial);

    app(RegisterPaymentService::class)->register($posted->fresh(), '66');

    /** @var Move $paid */
    $paid = $posted->fresh();

    expect($paid->documentStatus())->toBe(InvoiceStatus::Paid);

    $paid->forceFill(['state' => MoveState::Cancel])->save();

    expect($paid->fresh()->documentStatus())->toBe(InvoiceStatus::Cancelled);
});

it('quotes draft line totals with the same tax result as posting', function (): void {
    $company = presentationCompany();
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

    $draft = app(InvoiceFactory::class)->draft($company, $partner, [[
        'product' => $product,
        'quantity' => 2,
        'price_unit' => '100',
        'discount' => '10',
        'name' => 'Custom label',
    ]]);

    expect($draft->invoiceLines->first()->name)->toBe('Custom label');

    $preview = app(InvoiceLinePreview::class);
    $quoted = $preview->document($draft);
    $posted = app(PostMoveService::class)->post($draft->fresh());

    expect(Money::equals($quoted['total'], (string) $posted->amount_total))->toBeTrue()
        ->and(Money::equals($quoted['untaxed'], (string) $posted->amount_untaxed))->toBeTrue()
        ->and(Money::equals($quoted['tax'], (string) $posted->amount_tax))->toBeTrue();
});

it('renders every invoice theme and the editor status tracker', function (): void {
    $company = presentationCompany();
    $company->forceFill(['invoice_layout' => InvoiceLayout::Bold->value])->save();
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
    $draft = app(InvoiceFactory::class)->draft($company->fresh(), $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
    ]);

    $markers = [
        InvoiceLayout::Light->value => 'o_header_rule',
        InvoiceLayout::Boxed->value => 'o_header--boxed',
        InvoiceLayout::Bold->value => 'o_report_layout_bold',
        InvoiceLayout::Striped->value => 'o_report_layout_striped',
        InvoiceLayout::Bubble->value => 'o_shape_bubble',
        InvoiceLayout::Wave->value => 'o_wave_header',
        InvoiceLayout::Folder->value => 'o_folder_title',
    ];

    foreach (InvoiceLayout::cases() as $layout) {
        $company->forceFill(['invoice_layout' => $layout->value])->save();
        $html = view('vanadi-account::invoice-document', [
            'record' => $draft->fresh(['company', 'partner', 'lines.product']),
        ])->render();

        expect($html)->toContain('o_report_layout_'.$layout->value)
            ->and($html)->toContain($markers[$layout->value])
            ->and($html)->toContain('Acme Ltd');
    }

    $sample = ReportDocument::renderSample(
        DocumentLayoutSettings::fromCompany($company->fresh())->withLayout(InvoiceLayout::Bubble),
    );

    expect($sample)->toContain('justify-content: flex-start')
        ->and($sample)->toContain('o_report_layout_bubble')
        ->and($sample)->toContain('Acme Corporation')
        ->and($sample)->toContain('INV/2023/00003')
        ->and($sample)->toContain('Three-Seat Sofa')
        ->and($sample)->toContain('Payment terms: 30 Days');

    $geometricSettings = DocumentLayoutSettings::fromCompany(null);
    $geometricSettings->background = LayoutBackground::Geometric;

    $geometric = ReportDocument::renderSample($geometricSettings);

    expect($geometric)->toContain('o_layout_bg_geometric')
        ->and($geometric)->toContain('%23f4f2f7');

    $fontSettings = DocumentLayoutSettings::fromCompany(null);
    $fontSettings->font = ReportFont::OpenSans->value;
    $fonted = ReportDocument::renderSample($fontSettings);

    expect($fonted)->toContain('font-family: &#039;Open Sans&#039;, sans-serif')
        ->and($fonted)->not->toContain('font-family: "');

    $editor = view('vanadi-account::invoice-editor', ['move' => $draft->fresh()])->render();
    $preview = view('vanadi-account::invoice-layout-preview', [
        'layout' => InvoiceLayout::Folder,
        'companyName' => 'Theme Co',
        'currency' => 'KES',
    ])->render();
    $print = view('vanadi-account::print-move', [
        'record' => $draft->fresh(['company', 'partner', 'lines.product', 'lines.taxes']),
    ])->render();
    $picker = view('vanadi-account::document-layout-picker', [
        'active' => InvoiceLayout::Wave,
    ])->render();

    expect($editor)->toContain('Draft')
        ->and($editor)->toContain('vi-editor')
        ->and($preview)->toContain('o_report_layout_folder')
        ->and($preview)->toContain('o_folder_title')
        ->and($preview)->toContain('Theme Co')
        ->and($print)->toContain('o_report_layout_'.$company->fresh()->documentLayout()->value)
        ->and($print)->toContain('Print / Save PDF')
        ->and($print)->toContain('TAX INVOICE')
        ->and($picker)->toContain('Light')
        ->and($picker)->toContain('Folder')
        ->and($picker)->toContain('is-active')
        ->and($picker)->toContain('color: #111827');
});

it('covers invoice preview branches used by the line grid', function (): void {
    $company = presentationCompany();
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

    $draft = app(InvoiceFactory::class)->draft($company, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
    ]);
    $preview = app(InvoiceLinePreview::class);
    $line = $draft->invoiceLines->first();
    expect($line)->toBeInstanceOf(MoveLine::class);

    expect($preview->total($line, MoveType::OutInvoice))
        ->toBe($preview->quote($line, MoveType::OutInvoice)['total']);

    $line->unsetRelation('product');
    $preview->quote($line, MoveType::OutInvoice);

    $line->taxes()->detach();
    $preview->quote($line->fresh(), MoveType::OutInvoice);
    $preview->quote($line->fresh(), MoveType::InInvoice);

    $ghost = new MoveLine(['product_id' => 999999, 'quantity' => 1, 'price_unit' => 1, 'discount' => 0]);
    $preview->quote($ghost, MoveType::OutInvoice);

    $byCompany = new MoveLine([
        'company_id' => $company->id,
        'quantity' => 1,
        'price_unit' => 4,
        'discount' => 0,
    ]);
    $preview->quote($byCompany, MoveType::InRefund);

    $withCompany = new MoveLine(['quantity' => 1, 'price_unit' => 3, 'discount' => 0]);
    $withCompany->setRelation('company', $company);
    $withCompany->setRelation('product', null);
    $preview->quote($withCompany, MoveType::InInvoice);

    $draft->load('company');
    $viaMove = new MoveLine(['quantity' => 1, 'price_unit' => 8, 'discount' => 0]);
    $viaMove->setRelation('move', $draft);
    $preview->quote($viaMove, MoveType::OutInvoice);

    expect($preview->total(new MoveLine, MoveType::OutInvoice))->toBe('0.00');

    $posted = app(PostMoveService::class)->post($draft->fresh());
    $stored = $preview->document($posted);

    expect(Money::equals($stored['total'], (string) $posted->amount_total))->toBeTrue()
        ->and($stored['rows'])->not->toBeEmpty();

    $saved = new class($posted)
    {
        public function __construct(private Move $move) {}

        public function getRecord(): Move
        {
            return $this->move;
        }
    };
    $fromData = new class
    {
        /** @var array<string, mixed> */
        public array $data = ['move_type' => 'in_invoice'];

        public function getRecord(): string
        {
            return 'nope';
        }
    };

    expect($preview->typeFrom($saved))->toBe(MoveType::OutInvoice)
        ->and($preview->typeFrom($fromData))->toBe(MoveType::InInvoice)
        ->and($preview->typeFrom(null))->toBe(MoveType::OutInvoice);
});

it('uses Kenya tax invoice titles on customer documents', function (): void {
    $kenya = presentationCompany();
    $partner = Partner::query()->create([
        'company_id' => $kenya->id,
        'name' => 'Buyer',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $kenya->id,
        'name' => 'Widget',
        'list_price' => '100',
        'sale_tax_id' => $kenya->default_sale_tax_id,
        'income_account_id' => $kenya->income_account_id,
    ]);
    $invoice = app(InvoiceFactory::class)->draft($kenya, $partner, [
        ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
    ]);
    $credit = $invoice->replicate();
    $credit->forceFill([
        'move_type' => MoveType::OutRefund,
        'name' => 'RINV/1',
    ])->save();

    expect(ReportDocument::renderInvoice($invoice->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
        ->toContain('TAX INVOICE')
        ->and(ReportDocument::renderInvoice($credit->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
        ->toContain('CREDIT NOTE');

    $foreign = Company::query()->create([
        'name' => 'Foreign Co',
        'currency' => 'USD',
        'country_code' => 'US',
    ]);
    app(ChartInstaller::class)->install($foreign, 'generic');
    $foreignPartner = Partner::query()->create([
        'company_id' => $foreign->id,
        'name' => 'US Buyer',
        'is_customer' => true,
    ]);
    $foreignProduct = Product::query()->create([
        'company_id' => $foreign->id,
        'name' => 'Widget',
        'list_price' => '100',
        'sale_tax_id' => $foreign->fresh()->default_sale_tax_id,
        'income_account_id' => $foreign->fresh()->income_account_id,
    ]);
    $foreignInvoice = app(InvoiceFactory::class)->draft($foreign->fresh(), $foreignPartner, [
        ['product' => $foreignProduct, 'quantity' => 1, 'price_unit' => '100'],
    ]);

    expect(ReportDocument::renderInvoice($foreignInvoice->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
        ->toContain('Invoice')
        ->and(ReportDocument::renderInvoice($foreignInvoice->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
        ->not->toContain('TAX INVOICE');

    $bill = $foreignInvoice->replicate();
    $bill->forceFill(['move_type' => MoveType::InInvoice, 'name' => 'BILL/1'])->save();
    $refund = $foreignInvoice->replicate();
    $refund->forceFill(['move_type' => MoveType::InRefund, 'name' => 'REF/1'])->save();
    $entry = $foreignInvoice->replicate();
    $entry->forceFill(['move_type' => MoveType::Entry, 'name' => 'MISC/1'])->save();

    expect(ReportDocument::renderInvoice($bill->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
        ->toContain('Vendor bill')
        ->and(ReportDocument::renderInvoice($refund->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
        ->toContain('Vendor credit note')
        ->and(ReportDocument::renderInvoice($entry->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
        ->toContain('Journal entry');
});
