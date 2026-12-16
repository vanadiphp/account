<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Filament\Resources\Pages\ViewRecord;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;

class PrintMove extends ViewRecord
{
    protected static string $resource = MoveResource::class;

    protected string $view = 'vanadi-account::print-move';

    public function getTitle(): string
    {
        return 'Print '.($this->getRecord()->name ?: 'draft');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->getRecord()->load(['company', 'partner', 'lines.product', 'lines.account', 'lines.taxes']);

        return $data;
    }
}
