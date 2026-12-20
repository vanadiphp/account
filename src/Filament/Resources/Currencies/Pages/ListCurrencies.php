<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Currencies\Pages;

use Filament\Resources\Pages\ListRecords;
use Vanadi\Account\Filament\Resources\Currencies\CurrencyResource;

class ListCurrencies extends ListRecords
{
    protected static string $resource = CurrencyResource::class;
}
