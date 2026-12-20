<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\Pages\CreateVendorRefund;
use Vanadi\Account\Filament\Resources\Moves\Pages\EditVendorRefund;
use Vanadi\Account\Filament\Resources\Moves\Pages\ListVendorRefunds;
use Vanadi\Account\Filament\Resources\Moves\Pages\PrintVendorRefund;

class VendorRefundResource extends DocumentMoveResource
{
    protected static ?string $slug = 'refunds';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    protected static string|UnitEnum|null $navigationGroup = 'Vendors';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Refunds';

    protected static ?string $modelLabel = 'refund';

    protected static ?string $pluralModelLabel = 'refunds';

    public static function documentType(): MoveType
    {
        return MoveType::InRefund;
    }

    protected static function listPage(): string
    {
        return ListVendorRefunds::class;
    }

    protected static function createPage(): string
    {
        return CreateVendorRefund::class;
    }

    protected static function editPage(): string
    {
        return EditVendorRefund::class;
    }

    protected static function printPage(): string
    {
        return PrintVendorRefund::class;
    }
}
