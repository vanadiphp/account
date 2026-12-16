<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;

class ListMoves extends ListRecords
{
    protected static string $resource = MoveResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New invoice')];
    }
}
