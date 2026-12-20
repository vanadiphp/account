<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Coolsam\AlternativeShell\Resources\Pages\HasAlternativeShell;
use Filament\Resources\Pages\EditRecord;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\BelongsToMoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\EditsMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\HasMoveAlternativeShell;

class ShellEditMove extends EditRecord
{
    use BelongsToMoveResource;
    use EditsMove;
    use HasAlternativeShell;
    use HasMoveAlternativeShell {
        HasMoveAlternativeShell::getAlternativeShellPager insteadof HasAlternativeShell;
        HasMoveAlternativeShell::getAlternativeShellSmartButtons insteadof HasAlternativeShell;
        HasMoveAlternativeShell::getAlternativeShellStatus insteadof HasAlternativeShell;
    }

    protected static string $resource = MoveResource::class;

    protected function getHeaderActions(): array
    {
        return $this->moveHeaderActions();
    }
}
