<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Account\Services\RegisterPaymentService;
use Vanadi\Account\Support\Money;

class EditMove extends EditRecord
{
    protected static string $resource = MoveResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('post')
                ->label('Post')
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->visible(fn (Move $record): bool => $record->isDraft())
                ->requiresConfirmation()
                ->action(function (Move $record): void {
                    app(PostMoveService::class)->post($record);
                    $this->refreshFormData(['state', 'name', 'amount_untaxed', 'amount_tax', 'amount_total', 'amount_residual']);
                    Notification::make()->title('Move posted')->success()->send();
                }),
            Action::make('registerPayment')
                ->label('Register payment')
                ->icon('heroicon-o-banknotes')
                ->visible(fn (Move $record): bool => $record->isPosted() && Money::compare((string) $record->amount_residual, '0') > 0)
                ->form([
                    TextInput::make('amount')
                        ->numeric()
                        ->required()
                        ->default(fn (Move $record): string => (string) $record->amount_residual),
                ])
                ->action(function (array $data, Move $record): void {
                    app(RegisterPaymentService::class)->register($record, (string) $data['amount']);
                    $record->refresh();
                    $this->refreshFormData(['amount_residual']);
                    Notification::make()->title('Payment registered')->success()->send();
                }),
            Action::make('creditNote')
                ->label('Create credit note')
                ->icon('heroicon-o-arrow-uturn-left')
                ->visible(fn (Move $record): bool => $record->isPosted()
                    && in_array($record->move_type, [MoveType::OutInvoice, MoveType::InInvoice], true))
                ->requiresConfirmation()
                ->action(function (Move $record) {
                    $refund = app(InvoiceFactory::class)->reverse($record);
                    Notification::make()->title('Draft credit note '.$refund->id)->success()->send();

                    return redirect(MoveResource::getUrl('edit', ['record' => $refund]));
                }),
            Action::make('fiscalize')
                ->label('Fiscalize eTIMS')
                ->icon('heroicon-o-qr-code')
                ->visible(fn (Move $record): bool => $record->isPosted()
                    && class_exists(\Vanadi\Etims\Services\FiscalizeMove::class)
                    && in_array($record->move_type->value, ['out_invoice', 'out_refund'], true))
                ->action(function (Move $record): void {
                    $submission = app(\Vanadi\Etims\Services\FiscalizeMove::class)->queue($record);
                    $record->refresh();
                    $this->refreshFormData([
                        'etims_state',
                        'etims_invc_no',
                        'etims_cu_invoice_no',
                        'etims_receipt_no',
                        'etims_signature',
                        'etims_qr',
                        'etims_last_error',
                    ]);
                    $status = $submission?->status?->value ?? 'skipped';
                    $notification = Notification::make()->title('eTIMS: '.$status);
                    match ($status) {
                        'signed' => $notification->success(),
                        'failed' => $notification->danger(),
                        default => $notification->warning(),
                    };
                    $notification->send();
                }),
            DeleteAction::make()->visible(fn (Move $record): bool => $record->isDraft()),
        ];
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var Move $move */
        $move = $this->getRecord();
        if ($move->isPosted()) {
            $this->form->disabled();
        }
    }
}
