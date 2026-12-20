<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages\Concerns;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Mail;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;
use Vanadi\Account\Mail\InvoiceMail;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Services\InvoiceFactory;
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Account\Services\RegisterPaymentService;
use Vanadi\Account\Support\EtimsUi;
use Vanadi\Account\Support\Money;
use Vanadi\Etims\Services\FiscalizeMove;

trait EditsMove
{
    use RedirectsMisplacedMove;

    protected function getFormActions(): array
    {
        /** @var Move $record */
        $record = $this->getRecord();

        if (! $record->isDraft()) {
            return [
                $this->getCancelFormAction()->label('Back'),
            ];
        }

        return parent::getFormActions();
    }

    protected function beforeSave(): void
    {
        /** @var Move $record */
        $record = $this->getRecord();

        if ($record->isDraft()) {
            return;
        }

        Notification::make()
            ->title('Only drafts can be edited')
            ->danger()
            ->send();

        throw new Halt;
    }

    /**
     * @return array<int, Action|DeleteAction>
     */
    protected function moveHeaderActions(): array
    {
        return [
            Action::make('post')
                ->label('Confirm')
                ->color('success')
                ->icon('heroicon-o-check-circle')
                ->visible(fn (Move $record): bool => $record->isDraft())
                ->requiresConfirmation()
                ->action(function (Move $record): void {
                    app(PostMoveService::class)->post($record);
                    $this->refreshFormData(['state', 'name', 'amount_untaxed', 'amount_tax', 'amount_total', 'amount_residual']);
                    Notification::make()->title('Move posted')->success()->send();
                }),
            Action::make('send')
                ->label('Send')
                ->icon('heroicon-o-paper-airplane')
                ->visible(fn (Move $record): bool => $record->isPosted() && filled($record->partner?->email))
                ->requiresConfirmation()
                ->action(function (Move $record): void {
                    Mail::to($record->partner->email)
                        ->send(new InvoiceMail($record));
                    Notification::make()->title('Invoice emailed to '.$record->partner->email)->success()->send();
                }),
            Action::make('print')
                ->label('Print')
                ->icon('heroicon-o-printer')
                ->url(fn (Move $record): string => MovePages::recordUrl($record, 'print'))
                ->openUrlInNewTab(),
            Action::make('preview')
                ->label('Preview')
                ->icon('heroicon-o-eye')
                ->visible(fn (): bool => method_exists($this, 'hasSidePanePreview') && $this->hasSidePanePreview())
                ->action(fn () => $this->showSidePanePreview()),
            Action::make('registerPayment')
                ->label('Register payment')
                ->icon('heroicon-o-banknotes')
                ->visible(fn (Move $record): bool => $record->isPosted() && Money::compare((string) $record->amount_residual, '0') > 0)
                ->form([
                    TextInput::make('amount')
                        ->numeric()
                        ->required()
                        ->default(fn (Move $record): string => Money::round((string) $record->amount_residual)),
                ])
                ->action(function (array $data, Move $record): void {
                    app(RegisterPaymentService::class)->register($record, (string) $data['amount']);
                    $record->refresh();
                    $this->refreshFormData(['amount_residual']);
                    Notification::make()->title('Payment registered')->success()->send();
                }),
            Action::make('creditNote')
                ->label('Credit Note')
                ->icon('heroicon-o-arrow-uturn-left')
                ->visible(fn (Move $record): bool => $record->isPosted()
                    && in_array($record->move_type, [MoveType::OutInvoice, MoveType::InInvoice], true))
                ->requiresConfirmation()
                ->action(function (Move $record) {
                    $refund = app(InvoiceFactory::class)->reverse($record);
                    Notification::make()->title('Draft credit note '.$refund->id)->success()->send();

                    return redirect(MovePages::recordUrl($refund));
                }),
            Action::make('fiscalize')
                ->label('Fiscalize eTIMS')
                ->icon('heroicon-o-qr-code')
                ->visible(fn (Move $record): bool => $record->isPosted()
                    && class_exists(FiscalizeMove::class)
                    && EtimsUi::enabled($record->company)
                    && in_array($record->move_type->value, ['out_invoice', 'out_refund'], true))
                ->action(function (Move $record): void {
                    $submission = app(FiscalizeMove::class)->queue($record);
                    $record->refresh();
                    $this->refreshFormData([
                        'etims_state',
                        'etims_invc_no',
                        'etims_org_invc_no',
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

        $this->redirectMisplacedMove('edit');

        /** @var Move $move */
        $move = $this->getRecord();
        if (! $move->isDraft()) {
            $this->form->disabled();
        }
    }
}
