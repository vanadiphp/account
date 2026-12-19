<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Payments\Pages;

class ListCustomerPayments extends ListPayments
{
    protected static ?string $forcedType = 'inbound';
}
