<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;

if (MovePages::usesChatter() && MovePages::usesAlternativeShell()) {
    class EditCustomerInvoice extends ShellChatterEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::OutInvoice);
        }
    }
} elseif (MovePages::usesChatter()) {
    class EditCustomerInvoice extends ChatterEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::OutInvoice);
        }
    }
} elseif (MovePages::usesAlternativeShell()) {
    class EditCustomerInvoice extends ShellEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::OutInvoice);
        }
    }
} else {
    class EditCustomerInvoice extends EditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::OutInvoice);
        }
    }
}
