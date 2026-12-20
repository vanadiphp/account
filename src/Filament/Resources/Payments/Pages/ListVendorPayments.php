<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Payments\Pages;

class ListVendorPayments extends ListPayments
{
    protected static ?string $forcedType = 'outbound';
}
