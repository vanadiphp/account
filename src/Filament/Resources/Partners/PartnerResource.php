<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Partners;

use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;
use Vanadi\Account\Filament\Resources\Partners\Pages\CreatePartner;
use Vanadi\Account\Filament\Resources\Partners\Pages\EditPartner;
use Vanadi\Account\Filament\Resources\Partners\Pages\ListPartners;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Support\EtimsUi;
use Vanadi\Account\Support\SchemaColumns;

class PartnerResource extends Resource
{
    protected static ?string $model = Partner::class;

    protected static bool $suppliers = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Customers';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Customers';

    protected static ?string $modelLabel = 'customer';

    protected static ?string $pluralModelLabel = 'customers';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')->email()->maxLength(255),
                TextInput::make('vat')->label('VAT')->maxLength(64),
                Toggle::make('is_customer')->default(! static::$suppliers),
                Toggle::make('is_supplier')->default(static::$suppliers),
            ])->columns(2),
            Section::make('Kenya fiscal')
                ->visible(fn (): bool => SchemaColumns::has(Partner::class, 'kra_pin'))
                ->schema([
                    TextInput::make('kra_pin')->label('KRA PIN')->maxLength(20),
                    TextInput::make('etims_branch_id')->label('Branch')->maxLength(8)
                        ->visible(fn (): bool => EtimsUi::enabled()),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('email')->toggleable(),
                TextColumn::make('kra_pin')
                    ->label('PIN')
                    ->toggleable()
                    ->visible(fn (): bool => SchemaColumns::has(Partner::class, 'kra_pin')),
                IconColumn::make('is_customer')->boolean(),
                IconColumn::make('is_supplier')->boolean(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return static::$suppliers
            ? $query->where('is_supplier', true)
            : $query->where('is_customer', true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartners::route('/'),
            'create' => CreatePartner::route('/create'),
            'edit' => EditPartner::route('/{record}/edit'),
        ];
    }
}
