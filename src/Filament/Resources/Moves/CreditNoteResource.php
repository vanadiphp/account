<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\Pages\CreateCreditNote;
use Vanadi\Account\Filament\Resources\Moves\Pages\EditCreditNote;
use Vanadi\Account\Filament\Resources\Moves\Pages\ListCreditNotes;
use Vanadi\Account\Filament\Resources\Moves\Pages\PrintCreditNote;

class CreditNoteResource extends DocumentMoveResource
{
    protected static ?string $slug = 'credit-notes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    protected static string|UnitEnum|null $navigationGroup = 'Customers';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Credit Notes';

    protected static ?string $modelLabel = 'credit note';

    protected static ?string $pluralModelLabel = 'credit notes';

    public static function documentType(): MoveType
    {
        return MoveType::OutRefund;
    }

    protected static function listPage(): string
    {
        return ListCreditNotes::class;
    }

    protected static function createPage(): string
    {
        return CreateCreditNote::class;
    }

    protected static function editPage(): string
    {
        return EditCreditNote::class;
    }

    protected static function printPage(): string
    {
        return PrintCreditNote::class;
    }
}
