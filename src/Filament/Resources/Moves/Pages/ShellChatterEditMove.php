<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Coolsam\AlternativeShell\Resources\Pages\HasAlternativeShell;
use Coolsam\Chatter\Resources\Pages\HasChatterPanel;
use Filament\Resources\Pages\EditRecord;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\BelongsToMoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\EditsMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\HasMoveAlternativeShell;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\HasMoveSidePanePreview;

class ShellChatterEditMove extends EditRecord
{
    use BelongsToMoveResource;
    use EditsMove;
    use HasAlternativeShell;
    use HasChatterPanel {
        HasChatterPanel::getPageClasses insteadof HasAlternativeShell;
    }
    use HasMoveAlternativeShell {
        HasMoveAlternativeShell::getAlternativeShellPager insteadof HasAlternativeShell;
        HasMoveAlternativeShell::getAlternativeShellSmartButtons insteadof HasAlternativeShell;
        HasMoveAlternativeShell::getAlternativeShellStatus insteadof HasAlternativeShell;
    }
    use HasMoveSidePanePreview {
        HasMoveSidePanePreview::sidePanePreview insteadof HasChatterPanel;
    }

    protected static string $resource = MoveResource::class;

    protected string $view = 'chatter::pages.record';

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return [
            ...parent::getPageClasses(),
            ...($this->chatterIsEnabled() ? ['fc-split-page'] : []),
            ...($this->alternativeShellIsEnabled() ? ['fas-page'] : []),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->moveHeaderActions(),
            ...$this->chatterPlanActions(),
        ];
    }
}
