<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages\Concerns;

use Illuminate\Contracts\View\View;
use Vanadi\Account\Models\Move;

trait HasMoveSidePanePreview
{
    public function sidePanePreview(): View|string|null
    {
        /** @var Move $record */
        $record = $this->getRecord();

        return view('vanadi-account::invoice-preview-pane', [
            'move' => $record->loadMissing(['company', 'partner', 'lines.product', 'lines.taxes']),
        ]);
    }
}
