<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Coolsam\FormShell\Resources\Pages\HasFormShell;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\BelongsToMoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\EditsMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\HasMoveFormShell;

class ShellEditMove extends EditRecord
{
    use BelongsToMoveResource;
    use EditsMove;
    use HasFormShell;
    use HasMoveFormShell {
        HasMoveFormShell::getFormShellEyebrow insteadof HasFormShell;
        HasMoveFormShell::getFormShellTitle insteadof HasFormShell;
        HasMoveFormShell::getFormShellPager insteadof HasFormShell;
        HasMoveFormShell::getFormShellSmartButtons insteadof HasFormShell;
        HasMoveFormShell::getFormShellStatus insteadof HasFormShell;
    }

    protected static string $resource = MoveResource::class;

    protected string $view = 'filament-form-shell::pages.record';

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    protected function getHeaderActions(): array
    {
        return $this->moveHeaderActions();
    }
}
