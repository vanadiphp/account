<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;

if (MovePages::usesChatter() && MovePages::usesAlternativeShell()) {
    class EditCreditNote extends ShellChatterEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::OutRefund);
        }
    }
} elseif (MovePages::usesChatter()) {
    class EditCreditNote extends ChatterEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::OutRefund);
        }
    }
} elseif (MovePages::usesAlternativeShell()) {
    class EditCreditNote extends ShellEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::OutRefund);
        }
    }
} else {
    class EditCreditNote extends EditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::OutRefund);
        }
    }
}
