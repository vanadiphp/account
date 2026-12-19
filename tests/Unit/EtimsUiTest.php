<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Reports\ReportDocument;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Account\Support\EtimsUi;
use Vanadi\Filament\Support\ModuleAccess;
use Vanadi\Filament\Support\NavigationGate;

it('keeps eTIMS UI available when the app manager is absent', function (): void {
    expect(class_exists(ModuleAccess::class, false))->toBeFalse()
        ->and(class_exists(NavigationGate::class, false))->toBeFalse()
        ->and(EtimsUi::enabled())->toBeTrue()
        ->and(EtimsUi::enabled(new Company))->toBeTrue()
        ->and(EtimsUi::moveFieldsVisible())->toBeFalse()
        ->and(EtimsUi::productFieldsVisible())->toBeFalse()
        ->and(EtimsUi::deviceFieldsVisible())->toBeFalse();
});

it('hides eTIMS UI and the invoice receipt when the tenant app is uninstalled', function (): void {
    require_once __DIR__.'/../Stubs/module-access.php';

    if (! Schema::hasColumn('vanadi_moves', 'etims_state')) {
        Schema::table('vanadi_moves', function (Blueprint $table): void {
            $table->string('etims_state')->nullable();
        });
    }

    if (! Schema::hasColumn('vanadi_products', 'etims_item_cd')) {
        Schema::table('vanadi_products', function (Blueprint $table): void {
            $table->string('etims_item_cd')->nullable();
        });
    }

    if (! Schema::hasColumn('vanadi_companies', 'etims_device_serial')) {
        Schema::table('vanadi_companies', function (Blueprint $table): void {
            $table->string('etims_device_serial')->nullable();
        });
    }

    $company = Company::query()->create([
        'name' => 'Gate Co',
        'currency' => 'KES',
        'country_code' => 'KE',
    ]);
    app(ChartInstaller::class)->install($company, 'generic');
    $company->refresh();

    $partner = Partner::query()->create([
        'company_id' => $company->id,
        'name' => 'Buyer',
        'is_customer' => true,
    ]);
    $product = Product::query()->create([
        'company_id' => $company->id,
        'name' => 'Service',
        'list_price' => '100',
        'sale_tax_id' => $company->default_sale_tax_id,
        'income_account_id' => $company->income_account_id,
    ]);
    $posted = app(PostMoveService::class)->post(
        app(InvoiceFactory::class)->draft($company, $partner, [
            ['product' => $product, 'quantity' => 1, 'price_unit' => '100'],
        ])
    );

    view()->addNamespace('vanadi-etims', sys_get_temp_dir());
    $receipt = sys_get_temp_dir().'/receipt.blade.php';
    file_put_contents($receipt, 'ETIMS-RECEIPT');

    try {
        ModuleAccess::$installed = true;
        NavigationGate::$allow = true;

        expect(EtimsUi::enabled())->toBeTrue()
            ->and(EtimsUi::enabled($company))->toBeTrue()
            ->and(EtimsUi::moveFieldsVisible())->toBeTrue()
            ->and(EtimsUi::productFieldsVisible())->toBeTrue()
            ->and(EtimsUi::deviceFieldsVisible())->toBeTrue()
            ->and(ReportDocument::renderInvoice($posted->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
            ->toContain('ETIMS-RECEIPT');

        ModuleAccess::$installed = false;
        NavigationGate::$allow = false;

        expect(EtimsUi::enabled())->toBeFalse()
            ->and(EtimsUi::enabled($company))->toBeFalse()
            ->and(EtimsUi::moveFieldsVisible())->toBeFalse()
            ->and(EtimsUi::productFieldsVisible())->toBeFalse()
            ->and(EtimsUi::deviceFieldsVisible())->toBeFalse()
            ->and(ReportDocument::renderInvoice($posted->fresh(['company', 'partner', 'lines.product', 'lines.taxes'])))
            ->not->toContain('ETIMS-RECEIPT');

        NavigationGate::$allow = true;
        expect(EtimsUi::enabled())->toBeTrue();

        NavigationGate::$allow = false;
        expect(EtimsUi::enabled())->toBeFalse();
    } finally {
        ModuleAccess::$installed = true;
        NavigationGate::$allow = true;
        @unlink($receipt);
    }
});
