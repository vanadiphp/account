<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;

class ListCustomerInvoices extends ListMoves
{
    protected static ?MoveType $forcedType = MoveType::OutInvoice;

    public static function getResource(): string
    {
        return MovePages::resourceFor(MoveType::OutInvoice);
    }
}
