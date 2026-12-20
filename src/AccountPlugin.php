<?php

declare(strict_types=1);

namespace Vanadi\Account;

use Coolsam\AlternativeShell\AlternativeShellPlugin;
use Coolsam\Chatter\ChatterPlugin;
use Coolsam\FlexibleModal\FlexibleModalPlugin;
use Filament\Contracts\Plugin;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Vanadi\Account\Filament\AccountingNavigation;
use Vanadi\Account\Filament\Pages\ConfigureDocumentLayout;
use Vanadi\Account\Filament\Pages\PreviewDocumentLayout;
use Vanadi\Account\Filament\Pages\SetupAccounting;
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
use Vanadi\Account\Filament\Widgets\AccountingHealthWidget;

class AccountPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'vanadi-account';
    }

    public function register(Panel $panel): void
    {
        if (class_exists(ChatterPlugin::class)) {
            $panel->plugin(ChatterPlugin::make());
        }

        if (class_exists(AlternativeShellPlugin::class)) {
            $panel->plugin(AlternativeShellPlugin::make());
        }

        if (class_exists(FlexibleModalPlugin::class)) {
            $panel->plugin(FlexibleModalPlugin::make());
        }

        $panel
            ->navigationGroups([
                NavigationGroup::make(AccountingNavigation::CUSTOMERS)->icon(Heroicon::OutlinedUserGroup),
                NavigationGroup::make(AccountingNavigation::VENDORS)->icon(Heroicon::OutlinedTruck),
                NavigationGroup::make(AccountingNavigation::ACCOUNTING)->icon(Heroicon::OutlinedBanknotes),
                NavigationGroup::make(AccountingNavigation::SETUP)->icon(Heroicon::OutlinedCog6Tooth),
            ])
            ->navigationItems(AccountingNavigation::extraItems())
            ->resources([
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
            ])
            ->pages([
                ConfigureDocumentLayout::class,
                PreviewDocumentLayout::class,
                SetupAccounting::class,
            ])
            ->widgets([
                AccountingHealthWidget::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
