<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Journals\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Vanadi\Account\Filament\Resources\Journals\JournalResource;

class EditJournal extends EditRecord
{
    protected static string $resource = JournalResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
