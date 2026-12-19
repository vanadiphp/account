<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Vendors;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;
use Vanadi\Account\Filament\Resources\Partners\PartnerResource;
use Vanadi\Account\Filament\Resources\Vendors\Pages\CreateVendor;
use Vanadi\Account\Filament\Resources\Vendors\Pages\EditVendor;
use Vanadi\Account\Filament\Resources\Vendors\Pages\ListVendors;

class VendorResource extends PartnerResource
{
    protected static bool $suppliers = true;

    protected static ?string $slug = 'vendors';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|UnitEnum|null $navigationGroup = 'Vendors';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Vendors';

    protected static ?string $modelLabel = 'vendor';

    protected static ?string $pluralModelLabel = 'vendors';

    public static function getPages(): array
    {
        return [
            'index' => ListVendors::route('/'),
            'create' => CreateVendor::route('/create'),
            'edit' => EditVendor::route('/{record}/edit'),
        ];
    }
}
