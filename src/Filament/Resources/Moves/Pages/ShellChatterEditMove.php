<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Coolsam\Chatter\Resources\Pages\HasChatterPanel;
use Coolsam\FormShell\Resources\Pages\HasFormShell;
use Filament\Resources\Pages\EditRecord;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\BelongsToMoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\EditsMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\HasMoveFormShell;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\HasMoveSidePanePreview;

class ShellChatterEditMove extends EditRecord
{
    use BelongsToMoveResource;
    use EditsMove;
    use HasChatterPanel;
    use HasFormShell;
    use HasMoveFormShell {
        HasMoveFormShell::getFormShellEyebrow insteadof HasFormShell;
        HasMoveFormShell::getFormShellTitle insteadof HasFormShell;
        HasMoveFormShell::getFormShellPager insteadof HasFormShell;
        HasMoveFormShell::getFormShellSmartButtons insteadof HasFormShell;
        HasMoveFormShell::getFormShellStatus insteadof HasFormShell;
    }
    use HasMoveSidePanePreview {
        HasMoveSidePanePreview::sidePanePreview insteadof HasChatterPanel;
    }

    protected static string $resource = MoveResource::class;

    protected string $view = 'filament-form-shell::pages.record';

    protected function getHeaderActions(): array
    {
        return [
            ...$this->moveHeaderActions(),
            ...$this->chatterPlanActions(),
        ];
    }
}
