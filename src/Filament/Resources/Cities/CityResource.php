<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Cities;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;
use Vanadi\Account\Filament\Resources\Cities\Pages\ListCities;
use Vanadi\Account\Models\City;
use Vanadi\Account\Models\Country;

class CityResource extends Resource
{
    protected static ?string $model = City::class;

    protected static ?string $slug = 'cities';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 7;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $isScopedToTenant = false;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('country.name')->label('Country')->sortable()->searchable(),
                TextColumn::make('country.iso2')->label('ISO')->badge(),
                TextColumn::make('population')->numeric()->sortable()->toggleable(),
                TextColumn::make('timezone')->toggleable(),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('country_id')
                    ->label('Country')
                    ->options(fn (): array => Country::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCities::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
