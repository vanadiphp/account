<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Taxes\Pages;

use Filament\Resources\Pages\CreateRecord;
use Vanadi\Account\Filament\Resources\Taxes\TaxResource;

class CreateTax extends CreateRecord
{
    protected static string $resource = TaxResource::class;
}
