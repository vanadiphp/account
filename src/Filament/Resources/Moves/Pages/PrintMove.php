<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Filament\Resources\Pages\ViewRecord;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\BelongsToMoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\RedirectsMisplacedMove;

class PrintMove extends ViewRecord
{
    use BelongsToMoveResource;
    use RedirectsMisplacedMove;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->redirectMisplacedMove('print');
    }

    protected static string $resource = MoveResource::class;

    protected string $view = 'vanadi-account::print-move';

    public function getLayout(): string
    {
        return 'vanadi-account::reports.blank';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getLayoutData(): array
    {
        return [
            'title' => 'Preview '.($this->getRecord()->name ?: 'draft'),
        ];
    }

    public function getTitle(): string
    {
        return 'Preview '.($this->getRecord()->name ?: 'draft');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->getRecord()->load(['company', 'partner', 'lines.product', 'lines.account', 'lines.taxes']);

        return $data;
    }
}
