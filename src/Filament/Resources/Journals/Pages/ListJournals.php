<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Journals\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Vanadi\Account\Filament\Resources\Journals\JournalResource;

class ListJournals extends ListRecords
{
    protected static string $resource = JournalResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
