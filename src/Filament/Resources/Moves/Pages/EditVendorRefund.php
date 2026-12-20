<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;

if (MovePages::usesChatter() && MovePages::usesAlternativeShell()) {
    class EditVendorRefund extends ShellChatterEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InRefund);
        }
    }
} elseif (MovePages::usesChatter()) {
    class EditVendorRefund extends ChatterEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InRefund);
        }
    }
} elseif (MovePages::usesAlternativeShell()) {
    class EditVendorRefund extends ShellEditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InRefund);
        }
    }
} else {
    class EditVendorRefund extends EditMove
    {
        public static function getResource(): string
        {
            return MovePages::resourceFor(MoveType::InRefund);
        }
    }
}
