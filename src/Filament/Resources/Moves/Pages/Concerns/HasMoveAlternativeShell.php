<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages\Concerns;

use Coolsam\AlternativeShell\RecordPager;
use Coolsam\AlternativeShell\SmartButton;
use Coolsam\AlternativeShell\StatusBar;
use Vanadi\Account\Enums\InvoiceStatus;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;
use Vanadi\Account\Filament\Resources\Payments\PaymentResource;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Support\EtimsUi;

trait HasMoveAlternativeShell
{
    /**
     * @return array{position: int, total: int, previous: int|string|null, next: int|string|null}|null
     */
    public function getAlternativeShellPager(): ?array
    {
        if (! $this->alternativeShellIsEnabled() || ! (bool) config('filament-alternative-shell.pager', true)) {
            return null;
        }

        /** @var Move $record */
        $record = $this->getRecord();
        $resource = MovePages::resourceFor($record->move_type);

        return RecordPager::locate(
            $record,
            $resource::getEloquentQuery()
                ->where('move_type', $record->move_type)
                ->orderByDesc('id'),
        );
    }

    /**
     * @return array<int, SmartButton>
     */
    public function getAlternativeShellSmartButtons(): array
    {
        /** @var Move $record */
        $record = $this->getRecord();
        $buttons = [
            SmartButton::make('payments')
                ->label('Payments')
                ->count($record->payments()->count())
                ->url(fn (): string => PaymentResource::getUrl('index', [
                    'filters' => [
                        'invoice' => ['value' => $record->getKey()],
                    ],
                ])),
            SmartButton::make('creditNotes')
                ->label('Credit Notes')
                ->count($record->creditNotes()->count())
                ->url(fn (): string => MovePages::urlFor(
                    $record->move_type === MoveType::InInvoice ? MoveType::InRefund : MoveType::OutRefund,
                    'index',
                    ['reversed_entry_id' => $record->getKey()],
                )),
        ];

        $submissionResource = 'Vanadi\\Etims\\Filament\\Resources\\EtimsSubmissions\\EtimsSubmissionResource';
        $submissionModel = 'Vanadi\\Etims\\Models\\EtimsSubmission';

        if (class_exists($submissionResource) && class_exists($submissionModel) && EtimsUi::enabled($record->company)) {
            $buttons[] = SmartButton::make('etims')
                ->label('eTIMS')
                ->count($submissionModel::query()->where('move_id', $record->getKey())->count())
                ->url(fn (): string => $submissionResource::getUrl('index', [
                    'filters' => [
                        'move_id' => ['value' => $record->getKey()],
                    ],
                ]));
        }

        return $buttons;
    }

    public function getAlternativeShellStatus(): ?StatusBar
    {
        /** @var Move $record */
        $record = $this->getRecord();

        return static::moveAlternativeShellStatus($record->documentStatus());
    }

    public static function moveAlternativeShellStatus(InvoiceStatus $status): StatusBar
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
