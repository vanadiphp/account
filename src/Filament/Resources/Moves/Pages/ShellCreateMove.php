<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Coolsam\FormShell\Resources\Pages\HasFormShell;
use Coolsam\FormShell\StatusBar;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\BelongsToMoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\HasMoveFormShell;

class ShellCreateMove extends CreateMove
{
    use BelongsToMoveResource;
    use HasFormShell;
    use HasMoveFormShell {
        HasMoveFormShell::getFormShellEyebrow insteadof HasFormShell;
        HasMoveFormShell::getFormShellTitle insteadof HasFormShell;
        HasMoveFormShell::getFormShellPager insteadof HasFormShell;
        HasMoveFormShell::getFormShellSmartButtons insteadof HasFormShell;
        HasMoveFormShell::getFormShellStatus insteadof HasFormShell;
    }

    protected string $view = 'filament-form-shell::pages.record';

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function getHeading(): string|Htmlable
    {
        return $this->getFormShellTitle();
    }

    public function getFormShellEyebrow(): ?string
    {
        return match ($this->selectedType()) {
            MoveType::OutRefund => 'Credit Note',
            MoveType::InInvoice => 'Vendor Bill',
            MoveType::InRefund => 'Vendor Refund',
            MoveType::Entry => 'Journal Entry',
            default => 'Customer Invoice',
        };
    }

    public function getFormShellTitle(): string
    {
        return 'Draft';
    }

    public function getFormShellPager(): ?array
    {
        return null;
    }

    public function getFormShellSmartButtons(): array
    {
        return [];
    }

    public function getFormShellStatus(): ?StatusBar
    {
        return StatusBar::make([
            'draft' => 'Draft',
            'posted' => 'Posted',
            'paid' => 'Paid',
        ])->current('draft');
    }
}
