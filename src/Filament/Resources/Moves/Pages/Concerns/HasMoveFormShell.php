<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages\Concerns;

use Coolsam\FormShell\RecordPager;
use Coolsam\FormShell\SmartButton;
use Coolsam\FormShell\StatusBar;
use Illuminate\Contracts\Support\Htmlable;
use Vanadi\Account\Enums\InvoiceStatus;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Support\SchemaColumns;

trait HasMoveFormShell
{
    public function getHeading(): string|Htmlable
    {
        return $this->getFormShellTitle();
    }

    public function getFormShellEyebrow(): ?string
    {
        return static::moveFormShellEyebrow($this->getRecord());
    }

    public function getFormShellTitle(): string
    {
        /** @var Move $record */
        $record = $this->getRecord();

        return $record->name ?: 'Draft';
    }

    public function getFormShellPager(): ?array
    {
        /** @var Move $record */
        $record = $this->getRecord();
        $resource = MovePages::resource();

        return RecordPager::locate(
            $record,
            $resource::getEloquentQuery()
                ->where('move_type', $record->move_type)
                ->orderByDesc('id'),
        );
    }

    public function getFormShellSmartButtons(): array
    {
        /** @var Move $record */
        $record = $this->getRecord();
        $buttons = [
            SmartButton::make('payments')
                ->label('Payments')
                ->count($record->payments()->count()),
            SmartButton::make('creditNotes')
                ->label('Credit Notes')
                ->count($record->creditNotes()->count())
                ->url(function () use ($record): ?string {
                    $note = $record->creditNotes()->latest('id')->first();

                    return $note ? MovePages::url('edit', ['record' => $note]) : null;
                }),
        ];

        if (SchemaColumns::has(Move::class, 'etims_state')) {
            $buttons[] = SmartButton::make('etims')
                ->label('eTIMS')
                ->count(filled($record->etims_state ?? null) ? 1 : 0);
        }

        return $buttons;
    }

    public function getFormShellStatus(): ?StatusBar
    {
        /** @var Move $record */
        $record = $this->getRecord();

        return static::moveFormShellStatus($record->documentStatus());
    }

    public static function moveFormShellEyebrow(?Move $record): string
    {
        return match ($record?->move_type) {
            MoveType::OutInvoice => 'Customer Invoice',
            MoveType::OutRefund => 'Credit Note',
            MoveType::InInvoice => 'Vendor Bill',
            MoveType::InRefund => 'Vendor Refund',
            default => 'Journal Entry',
        };
    }

    public static function moveFormShellStatus(InvoiceStatus $status): StatusBar
    {
        if ($status === InvoiceStatus::Cancelled) {
            return StatusBar::make([
                'draft' => 'Draft',
                'cancelled' => 'Cancelled',
            ])->current('cancelled');
        }

        $current = match ($status) {
            InvoiceStatus::Draft => 'draft',
            InvoiceStatus::Posted => 'posted',
            InvoiceStatus::Partial, InvoiceStatus::Paid => 'paid',
            InvoiceStatus::Cancelled => 'cancelled',
        };

        return StatusBar::make([
            'draft' => 'Draft',
            'posted' => 'Posted',
            'paid' => $status === InvoiceStatus::Partial ? 'Partially paid' : 'Paid',
        ])
            ->current($current)
            ->ribbon($status === InvoiceStatus::Paid ? 'PAID' : null);
    }
}
