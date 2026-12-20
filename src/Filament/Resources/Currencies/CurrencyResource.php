<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Currencies;

use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;
use Vanadi\Account\Filament\Resources\Currencies\Pages\EditCurrency;
use Vanadi\Account\Filament\Resources\Currencies\Pages\ListCurrencies;
use Vanadi\Account\Models\Currency;

class CurrencyResource extends Resource
{
    protected static ?string $model = Currency::class;

    protected static ?string $slug = 'currencies';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'code';

    protected static bool $isScopedToTenant = false;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->disabled(),
            TextInput::make('name')->disabled(),
            TextInput::make('symbol')->required()->maxLength(16),
            Select::make('symbol_position')
                ->label('Symbol position')
                ->options([
                    'before' => 'Before amount',
                    'after' => 'After amount',
                ])
                ->required(),
            TextInput::make('decimal_places')
                ->label('Decimal places')
                ->numeric()
                ->minValue(0)
                ->maxValue(4)
                ->required(),
            Toggle::make('active')
                ->helperText('Only active currencies can be chosen on companies and documents.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->badge()->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('symbol')->searchable(),
                TextColumn::make('symbol_position')->label('Symbol position')->badge(),
                TextColumn::make('decimal_places')->label('Decimals')->toggleable(),
                IconColumn::make('active')->boolean()->sortable(),
            ])
            ->defaultSort('code')
            ->filters([
                TernaryFilter::make('active'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCurrencies::route('/'),
            'edit' => EditCurrency::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
