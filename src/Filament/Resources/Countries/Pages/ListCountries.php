<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Countries\Pages;

use Filament\Resources\Pages\ListRecords;
use Vanadi\Account\Filament\Resources\Countries\CountryResource;

class ListCountries extends ListRecords
{
    protected static string $resource = CountryResource::class;
}
