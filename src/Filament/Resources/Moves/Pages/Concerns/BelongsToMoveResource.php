<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages\Concerns;

use Vanadi\Account\Filament\Resources\Moves\MovePages;

trait BelongsToMoveResource
{
    public static function getResource(): string
    {
        return MovePages::resource();
    }
}
