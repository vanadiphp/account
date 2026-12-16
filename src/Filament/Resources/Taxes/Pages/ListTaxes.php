<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Taxes\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Vanadi\Account\Filament\Resources\Taxes\TaxResource;

class ListTaxes extends ListRecords
{
    protected static string $resource = TaxResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
