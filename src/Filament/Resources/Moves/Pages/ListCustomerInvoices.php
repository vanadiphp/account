<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Vanadi\Account\Enums\MoveType;

class ListCustomerInvoices extends ListMoves
{
    protected static ?MoveType $forcedType = MoveType::OutInvoice;
}
