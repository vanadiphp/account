<?php

declare(strict_types=1);

namespace Vanadi\Account\Vanadi;

use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Vanadi\Account\AccountPlugin;
use Vanadi\Account\Filament\Resources\Accounts\AccountResource;
use Vanadi\Account\Filament\Resources\Companies\CompanyResource;
use Vanadi\Account\Filament\Resources\Journals\JournalResource;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Partners\PartnerResource;
use Vanadi\Account\Filament\Resources\Products\ProductResource;
use Vanadi\Account\Filament\Resources\Taxes\TaxResource;
use Vanadi\Filament\Contracts\VanadiModule;
use Vanadi\Filament\Support\PanelDefinition;

final class AccountModule implements VanadiModule
{
    public function id(): string
    {
        return 'account';
    }

    public function label(): string
    {
        return 'Accounting';
    }

    public function dependsOn(): array
    {
        return [];
    }

    public function panels(): array
    {
        return [
            'accounting' => new PanelDefinition(
                id: 'accounting',
                path: 'accounting',
                brandName: 'Accounting',
                owningModuleId: 'account',
                sort: 20,
                icon: Heroicon::OutlinedBanknotes,
                accent: Color::Blue,
            ),
        ];
    }

    public function pluginsFor(string $panelId): array
    {
        if ($panelId !== 'accounting') {
            return [];
        }

        return [AccountPlugin::make()];
    }

    public function resources(): array
    {
        return [
            CompanyResource::class,
            PartnerResource::class,
            ProductResource::class,
            MoveResource::class,
            JournalResource::class,
            TaxResource::class,
            AccountResource::class,
        ];
    }
}
