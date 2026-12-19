<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Coolsam\Chatter\Resources\Pages\HasChatterPanel;
use Filament\Resources\Pages\EditRecord;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\BelongsToMoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\EditsMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\HasMoveSidePanePreview;

class ChatterEditMove extends EditRecord
{
    use BelongsToMoveResource;
    use EditsMove;
    use HasChatterPanel;
    use HasMoveSidePanePreview {
        HasMoveSidePanePreview::sidePanePreview insteadof HasChatterPanel;
    }

    protected static string $resource = MoveResource::class;

    protected string $view = 'chatter::pages.record';

    protected function getHeaderActions(): array
    {
        return [
            ...$this->moveHeaderActions(),
            ...$this->chatterPlanActions(),
        ];
    }
}
