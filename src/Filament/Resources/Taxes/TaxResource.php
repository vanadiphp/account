<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Taxes;

use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;
use Vanadi\Account\Enums\TaxAmountType;
use Vanadi\Account\Filament\Forms\CompanySelect;
use Vanadi\Account\Filament\Resources\Taxes\Pages\CreateTax;
use Vanadi\Account\Filament\Resources\Taxes\Pages\EditTax;
use Vanadi\Account\Filament\Resources\Taxes\Pages\ListTaxes;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Support\EtimsUi;

class TaxResource extends Resource
{
    protected static ?string $model = Tax::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            Select::make('amount_type')
                ->options(collect(TaxAmountType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->name])->all())
                ->required()
                ->default(TaxAmountType::Percent->value),
            TextInput::make('amount')->numeric()->required()->default(0),
            Select::make('type_tax_use')->options([
                'sale' => 'Sale',
                'purchase' => 'Purchase',
                'none' => 'None',
            ])->required()->default('sale'),
            TextInput::make('external_code')->label('eTIMS taxTyCd')->maxLength(8)
                ->visible(fn (): bool => EtimsUi::enabled()),
            CompanySelect::account('invoice_account_id', 'invoiceAccount'),
            CompanySelect::account('refund_account_id', 'refundAccount'),
            Toggle::make('price_include')->default(false),
            Toggle::make('active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('company.name'),
                TextColumn::make('amount')->numeric(decimalPlaces: 2),
                TextColumn::make('type_tax_use')->badge(),
                TextColumn::make('external_code')->label('taxTyCd')->badge()->toggleable()
                    ->visible(fn (): bool => EtimsUi::enabled()),
                IconColumn::make('active')->boolean(),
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

    public static function getPages(): array
    {
        return [
            'index' => ListTaxes::route('/'),
            'create' => CreateTax::route('/create'),
            'edit' => EditTax::route('/{record}/edit'),
        ];
    }
}
