<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves;

use Vanadi\Account\Filament\Resources\Moves\Concerns\ConfiguresMoveChatter;

class ChatterCustomerInvoiceResource extends CustomerInvoiceResource
{
    use ConfiguresMoveChatter;
}
