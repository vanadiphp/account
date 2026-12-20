<?php

declare(strict_types=1);

namespace Vanadi\Account\Vanadi;

use Vanadi\Account\AccountPlugin;
use Vanadi\Account\Filament\Resources\Accounts\AccountResource;
use Vanadi\Account\Filament\Resources\Cities\CityResource;
use Vanadi\Account\Filament\Resources\Companies\CompanyResource;
use Vanadi\Account\Filament\Resources\Countries\CountryResource;
use Vanadi\Account\Filament\Resources\Currencies\CurrencyResource;
use Vanadi\Account\Filament\Resources\Journals\JournalResource;
use Vanadi\Account\Filament\Resources\Moves\MovePages;
use Vanadi\Account\Filament\Resources\Partners\PartnerResource;
use Vanadi\Account\Filament\Resources\Payments\PaymentResource;
use Vanadi\Account\Filament\Resources\Products\ProductResource;
use Vanadi\Account\Filament\Resources\Taxes\TaxResource;
use Vanadi\Account\Filament\Resources\Vendors\VendorResource;

/**
 * Registered with vanadiphp/filament via RegisterVanadiModules when that package is installed.
 * Intentionally avoids type-hinting Vanadi\Filament classes so account stays installable alone.
 */
final class AccountModule
{
    public function id(): string
    {
        return 'account';
    }

    public function label(): string
    {
        return 'Accounting';
    }

    public function description(): string
    {
        return 'Chart of accounts, journals, partners, products, and invoicing for each company.';
    }

    public function icon(): string
    {
        return 'heroicon-o-banknotes';
    }

    public function color(): string
    {
        return '#2563EB';
    }

    /**
     * @return list<string>
     */
    public function dependsOn(): array
    {
        return [];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function panels(): array
    {
        return [
            'accounting' => [
                'path' => 'accounting',
                'brandName' => 'Accounting',
                'owningModuleId' => 'account',
                'sort' => 20,
                'icon' => 'banknotes',
                'accent' => 'blue',
            ],
        ];
    }

    /**
     * @return list<object>
     */
    public function pluginsFor(string $panelId): array
    {
        if ($panelId !== 'accounting') {
            return [];
        }

        return [AccountPlugin::make()];
    }

    /**
     * @return list<class-string>
     */
    public function resources(): array
    {
        return [
            CompanyResource::class,
            PartnerResource::class,
            VendorResource::class,
            ProductResource::class,
            ...MovePages::resources(),
            PaymentResource::class,
            JournalResource::class,
            TaxResource::class,
            AccountResource::class,
            CurrencyResource::class,
            CountryResource::class,
            CityResource::class,
        ];
    }
}
