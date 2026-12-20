<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\Pages;

use Coolsam\FilamentGrid\Concerns\HasGridListing;
use Coolsam\FilamentGrid\Grid;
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

        if ($type instanceof MoveType && $type !== MoveType::Entry) {
            $grid->createUrl(fn (): string => MovePages::createUrl($type));
        }

        $originId = request()->integer('reversed_entry_id');

        if ($originId < 1) {
            return $grid;
        }

        return $grid->query(function () use ($originId) {
            return static::getResource()::getEloquentQuery()
                ->where('reversed_entry_id', $originId);
        });
    }

    protected function getHeaderActions(): array
    {
        return match ($this->requestedType()) {
            MoveType::OutInvoice => [
                CreateAction::make()
                    ->label('New invoice')
                    ->url(MovePages::createUrl(MoveType::OutInvoice)),
            ],
            MoveType::OutRefund => [
                CreateAction::make()
                    ->label('New credit note')
                    ->url(MovePages::createUrl(MoveType::OutRefund)),
            ],
            MoveType::InInvoice => [
                CreateAction::make()
                    ->label('New bill')
                    ->url(MovePages::createUrl(MoveType::InInvoice)),
            ],
            MoveType::InRefund => [
                CreateAction::make()
                    ->label('New refund')
                    ->url(MovePages::createUrl(MoveType::InRefund)),
            ],
            default => [
                CreateAction::make()
                    ->label('New journal entry')
                    ->url(MovePages::createUrl(MoveType::Entry)),
            ],
        };
    }

    private function requestedType(): ?MoveType
    {
        if (static::$forcedType instanceof MoveType) {
            return static::$forcedType;
        }

        $resource = static::getResource();

        if (method_exists($resource, 'documentType')) {
            return $resource::documentType();
        }

        return MoveType::Entry;
    }
}
