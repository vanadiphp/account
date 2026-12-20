<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;

if (MovePages::usesChatter() && MovePages::usesAlternativeShell()) {
    class EditVendorBill extends ShellChatterEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InInvoice);
        }
    }
} elseif (MovePages::usesChatter()) {
    class EditVendorBill extends ChatterEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InInvoice);
        }
    }
} elseif (MovePages::usesAlternativeShell()) {
    class EditVendorBill extends ShellEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InInvoice);
        }
    }
} else {
    class EditVendorBill extends EditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InInvoice);
        }
    }
}
