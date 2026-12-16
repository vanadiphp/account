<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Accounts\Pages;

use Filament\Resources\Pages\CreateRecord;
use Vanadi\Account\Filament\Resources\Accounts\AccountResource;

class CreateAccount extends CreateRecord
{
    protected static string $resource = AccountResource::class;
}
