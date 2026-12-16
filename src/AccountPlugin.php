<?php

declare(strict_types=1);

namespace Vanadi\Account;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Vanadi\Account\Filament\Resources\Companies\CompanyResource;
use Vanadi\Account\Filament\Resources\Journals\JournalResource;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Partners\PartnerResource;
use Vanadi\Account\Filament\Resources\Products\ProductResource;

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
        $panel->resources([
            CompanyResource::class,
            PartnerResource::class,
            ProductResource::class,
            MoveResource::class,
            JournalResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
