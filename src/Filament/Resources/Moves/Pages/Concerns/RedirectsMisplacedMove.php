<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages\Concerns;

use Vanadi\Account\Filament\Resources\Moves\MovePages;
use Vanadi\Account\Models\Move;

trait RedirectsMisplacedMove
{
    protected function redirectMisplacedMove(string $page): void
    {
        $record = $this->getRecord();

        if (! $record instanceof Move) {
            return;
        }

        $expected = MovePages::resourceFor($record->move_type);

        if (static::getResource() === $expected) {
            return;
        }

        $this->redirect(MovePages::recordUrl($record, $page), navigate: false);
    }
}
