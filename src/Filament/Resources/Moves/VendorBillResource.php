<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\Pages\CreateVendorBill;
use Vanadi\Account\Filament\Resources\Moves\Pages\EditVendorBill;
use Vanadi\Account\Filament\Resources\Moves\Pages\ListVendorBills;
use Vanadi\Account\Filament\Resources\Moves\Pages\PrintVendorBill;

class VendorBillResource extends DocumentMoveResource
{
    protected static ?string $slug = 'bills';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Vendors';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Bills';

    protected static ?string $modelLabel = 'bill';

    protected static ?string $pluralModelLabel = 'bills';

    public static function documentType(): MoveType
    {
        return MoveType::InInvoice;
    }

    protected static function listPage(): string
    {
        return ListVendorBills::class;
    }

    protected static function createPage(): string
    {
        return CreateVendorBill::class;
    }

    protected static function editPage(): string
    {
        return EditVendorBill::class;
    }

    protected static function printPage(): string
    {
        return PrintVendorBill::class;
    }
}
