<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Currencies\Pages;

use Filament\Resources\Pages\EditRecord;
use Vanadi\Account\Filament\Resources\Currencies\CurrencyResource;

class EditCurrency extends EditRecord
{
    protected static string $resource = CurrencyResource::class;
}
