<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;

class ListVendorRefunds extends ListMoves
{
    protected static ?MoveType $forcedType = MoveType::InRefund;

    public static function getResource(): string
    {
        return MovePages::resourceFor(MoveType::InRefund);
    }
}
