<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;

if (MovePages::usesAlternativeShell()) {
    class CreateVendorRefund extends ShellCreateMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InRefund);
        }
    }
} else {
    class CreateVendorRefund extends CreateMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InRefund);
        }
    }
}
