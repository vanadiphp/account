<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Partners\Pages;

use Filament\Resources\Pages\CreateRecord;
use Vanadi\Account\Filament\Resources\Partners\PartnerResource;

class CreatePartner extends CreateRecord
{
    protected static string $resource = PartnerResource::class;
}
