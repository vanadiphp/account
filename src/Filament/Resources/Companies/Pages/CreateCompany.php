<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Companies\Pages;

use Filament\Resources\Pages\CreateRecord;
use Vanadi\Account\Filament\Resources\Companies\CompanyResource;

class CreateCompany extends CreateRecord
{
    protected static string $resource = CompanyResource::class;
}
