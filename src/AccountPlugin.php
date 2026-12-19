<?php

declare(strict_types=1);

namespace Vanadi\Account;

use Filament\Contracts\Plugin;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Vanadi\Account\Filament\Pages\ConfigureDocumentLayout;
use Vanadi\Account\Filament\Pages\PreviewDocumentLayout;
use Vanadi\Account\Filament\Pages\SetupAccounting;
use Vanadi\Account\Filament\Resources\Accounts\AccountResource;
use Vanadi\Account\Filament\Resources\Companies\CompanyResource;
use Vanadi\Account\Filament\Resources\Journals\JournalResource;
use Vanadi\Account\Filament\Resources\Moves\MovePages;
use Vanadi\Account\Filament\Resources\Partners\PartnerResource;
use Vanadi\Account\Filament\Resources\Products\ProductResource;
use Vanadi\Account\Filament\Resources\Taxes\TaxResource;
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
        if (class_exists(\Coolsam\Chatter\ChatterPlugin::class)) {
            $panel->plugin(\Coolsam\Chatter\ChatterPlugin::make());
        }

        if (class_exists(\Coolsam\FormShell\FormShellPlugin::class)) {
            $panel->plugin(\Coolsam\FormShell\FormShellPlugin::make());
        }

        if (class_exists(\Coolsam\FlexibleModal\FlexibleModalPlugin::class)) {
            $panel->plugin(\Coolsam\FlexibleModal\FlexibleModalPlugin::make());
        }

        $panel
            ->navigationGroups([
                NavigationGroup::make('Accounting')->icon(Heroicon::OutlinedBanknotes),
            ])
            ->resources([
                CompanyResource::class,
                PartnerResource::class,
                ProductResource::class,
                MovePages::resource(),
                JournalResource::class,
                TaxResource::class,
                AccountResource::class,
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
