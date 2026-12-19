<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Coolsam\FilamentGrid\Concerns\HasGridListing;
use Coolsam\FilamentGrid\Grid;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\MovePages;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\Concerns\BelongsToMoveResource;

class ListMoves extends ListRecords
{
    use BelongsToMoveResource;
    use HasGridListing;

    protected static string $resource = MoveResource::class;

    public function grid(Grid $grid): Grid
    {
        return MoveResource::grid($grid)->editable(false);
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New invoice')
                ->url(MovePages::url('create').'?move_type='.MoveType::OutInvoice->value),
            Action::make('newVendorBill')
                ->label('New vendor bill')
                ->icon('heroicon-o-document-plus')
                ->url(MovePages::url('create').'?move_type='.MoveType::InInvoice->value),
            Action::make('newCreditNote')
                ->label('New credit note')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('gray')
                ->url(MovePages::url('create').'?move_type='.MoveType::OutRefund->value),
        ];
    }
}
