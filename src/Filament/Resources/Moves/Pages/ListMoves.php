<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Coolsam\FilamentGrid\Concerns\HasGridListing;
use Coolsam\FilamentGrid\Grid;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\BelongsToMoveResource;

class ListMoves extends ListRecords
{
    use BelongsToMoveResource;
    use HasGridListing;

    protected static string $resource = MoveResource::class;

    protected static ?MoveType $forcedType = null;

    public function getTitle(): string|Htmlable
    {
        return match ($this->requestedType()) {
            MoveType::OutInvoice => 'Invoices',
            MoveType::OutRefund => 'Credit Notes',
            MoveType::InInvoice => 'Bills',
            MoveType::InRefund => 'Refunds',
            default => 'Journal Entries',
        };
    }

    public function grid(Grid $grid): Grid
    {
        $grid = MoveResource::grid($grid)->editable(false);
        $type = $this->requestedType();

        if ($type instanceof MoveType) {
            $grid->createUrl(fn (): string => MovePages::url('create', ['move_type' => $type->value]));
        }

        $originId = request()->integer('reversed_entry_id');

        if ($originId < 1) {
            return $grid;
        }

        return $grid->query(function () use ($originId) {
            return MovePages::resource()::getEloquentQuery()
                ->where('reversed_entry_id', $originId);
        });
    }

    protected function getHeaderActions(): array
    {
        return match ($this->requestedType()) {
            MoveType::OutInvoice => [
                CreateAction::make()
                    ->label('New invoice')
                    ->url(MovePages::url('create', ['move_type' => MoveType::OutInvoice->value])),
            ],
            MoveType::OutRefund => [
                CreateAction::make()
                    ->label('New credit note')
                    ->url(MovePages::url('create', ['move_type' => MoveType::OutRefund->value])),
            ],
            MoveType::InInvoice => [
                CreateAction::make()
                    ->label('New bill')
                    ->url(MovePages::url('create', ['move_type' => MoveType::InInvoice->value])),
            ],
            MoveType::InRefund => [
                CreateAction::make()
                    ->label('New refund')
                    ->url(MovePages::url('create', ['move_type' => MoveType::InRefund->value])),
            ],
            default => [
                CreateAction::make()
                    ->label('New invoice')
                    ->url(MovePages::url('create', ['move_type' => MoveType::OutInvoice->value])),
                Action::make('newVendorBill')
                    ->label('New vendor bill')
                    ->icon('heroicon-o-document-plus')
                    ->url(MovePages::url('create', ['move_type' => MoveType::InInvoice->value])),
                Action::make('newCreditNote')
                    ->label('New credit note')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('gray')
                    ->url(MovePages::url('create', ['move_type' => MoveType::OutRefund->value])),
            ],
        };
    }

    private function requestedType(): ?MoveType
    {
        if (static::$forcedType instanceof MoveType) {
            return static::$forcedType;
        }

        $type = request()->query('move_type');

        return is_string($type) ? MoveType::tryFrom($type) : null;
    }
}
