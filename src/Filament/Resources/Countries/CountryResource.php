<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Countries;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;
use Vanadi\Account\Filament\Resources\Countries\Pages\ListCountries;
use Vanadi\Account\Models\Country;

class CountryResource extends Resource
{
    protected static ?string $model = Country::class;

    protected static ?string $slug = 'countries';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $isScopedToTenant = false;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('iso2')->label('ISO')->badge()->searchable(),
                TextColumn::make('iso3')->label('ISO3')->toggleable(),
                TextColumn::make('region')->toggleable()->sortable(),
                TextColumn::make('cities_count')->counts('cities')->label('Cities'),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCountries::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
