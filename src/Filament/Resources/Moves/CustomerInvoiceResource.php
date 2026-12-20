<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\Pages\CreateCustomerInvoice;
use Vanadi\Account\Filament\Resources\Moves\Pages\EditCustomerInvoice;
use Vanadi\Account\Filament\Resources\Moves\Pages\ListCustomerInvoices;
use Vanadi\Account\Filament\Resources\Moves\Pages\PrintCustomerInvoice;

class CustomerInvoiceResource extends DocumentMoveResource
{
    protected static ?string $slug = 'invoices';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Customers';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Invoices';

    protected static ?string $modelLabel = 'invoice';

    protected static ?string $pluralModelLabel = 'invoices';

    public static function documentType(): MoveType
    {
        return MoveType::OutInvoice;
    }

    protected static function listPage(): string
    {
        return ListCustomerInvoices::class;
    }

    protected static function createPage(): string
    {
        return CreateCustomerInvoice::class;
    }

    protected static function editPage(): string
    {
        return EditCustomerInvoice::class;
    }

    protected static function printPage(): string
    {
        return PrintCustomerInvoice::class;
    }
}
