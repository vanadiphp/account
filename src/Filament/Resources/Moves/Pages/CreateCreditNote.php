<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;

if (MovePages::usesAlternativeShell()) {
    class CreateCreditNote extends ShellCreateMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::OutRefund);
        }
    }
} else {
    class CreateCreditNote extends CreateMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::OutRefund);
        }
    }
}
