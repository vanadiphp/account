<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Vendors\Pages;

use Filament\Resources\Pages\CreateRecord;
use Vanadi\Account\Filament\Resources\Vendors\VendorResource;

class CreateVendor extends CreateRecord
{
    protected static string $resource = VendorResource::class;
}
