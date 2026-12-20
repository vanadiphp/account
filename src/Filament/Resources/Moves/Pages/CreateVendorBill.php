<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;

if (MovePages::usesAlternativeShell()) {
    class CreateVendorBill extends ShellCreateMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InInvoice);
        }
    }
} else {
    class CreateVendorBill extends CreateMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InInvoice);
        }
    }
}
