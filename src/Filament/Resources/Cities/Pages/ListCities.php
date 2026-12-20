<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Cities\Pages;

use Filament\Resources\Pages\ListRecords;
use Vanadi\Account\Filament\Resources\Cities\CityResource;

class ListCities extends ListRecords
{
    protected static string $resource = CityResource::class;
}
