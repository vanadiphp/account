<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Journals\Pages;

use Filament\Resources\Pages\CreateRecord;
use Vanadi\Account\Filament\Resources\Journals\JournalResource;

class CreateJournal extends CreateRecord
{
    protected static string $resource = JournalResource::class;
}
