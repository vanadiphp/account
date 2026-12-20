<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Filament\Resources\Pages\EditRecord;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\BelongsToMoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\EditsMove;

class EditMove extends EditRecord
{
    use BelongsToMoveResource;
    use EditsMove;

    protected static string $resource = MoveResource::class;

    protected function getHeaderActions(): array
    {
        return $this->moveHeaderActions();
    }
}
