<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Products;

use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;
use Vanadi\Account\Filament\Resources\Products\Pages\CreateProduct;
use Vanadi\Account\Filament\Resources\Products\Pages\EditProduct;
use Vanadi\Account\Filament\Resources\Products\Pages\ListProducts;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Support\SchemaColumns;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|UnitEnum|null $navigationGroup = 'Accounting';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    /** Avoid colliding with host app Product resources that also use `/products`. */
    protected static ?string $slug = 'account-products';

    protected static ?string $navigationLabel = 'Products';

    protected static ?string $modelLabel = 'product';

    protected static ?string $pluralModelLabel = 'products';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('default_code')->label('SKU')->maxLength(64),
                TextInput::make('list_price')->numeric()->required()->default(0),
                TextInput::make('standard_price')->numeric()->default(0),
                Select::make('sale_tax_id')->relationship('saleTax', 'name')->searchable()->preload(),
                Select::make('purchase_tax_id')->relationship('purchaseTax', 'name')->searchable()->preload(),
                Select::make('income_account_id')->relationship('incomeAccount', 'name')->searchable()->preload(),
                Select::make('expense_account_id')->relationship('expenseAccount', 'name')->searchable()->preload(),
                Toggle::make('active')->default(true),
            ])->columns(2),
            Section::make('Kenya / eTIMS item')
                ->visible(fn (): bool => SchemaColumns::has(Product::class, 'etims_item_cd'))
                ->schema([
                    TextInput::make('etims_item_cd')->label('Item code')->maxLength(32),
                    TextInput::make('etims_item_cls_cd')->label('Class code')->maxLength(16),
                    TextInput::make('etims_pkg_unit_cd')->label('Pkg unit')->maxLength(8),
                    TextInput::make('etims_qty_unit_cd')->label('Qty unit')->maxLength(8),
                    TextInput::make('etims_origin_country')->label('Origin')->maxLength(2)->default('KE'),
                    TextInput::make('etims_product_type')->label('Product type')->maxLength(8),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('default_code')->label('SKU')->toggleable(),
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('company.name'),
                TextColumn::make('list_price')->numeric(decimalPlaces: 2),
                TextColumn::make('saleTax.name')->label('Tax')->toggleable(),
                TextColumn::make('etims_item_cd')
                    ->label('eTIMS item')
                    ->toggleable()
                    ->visible(fn (): bool => SchemaColumns::has(Product::class, 'etims_item_cd')),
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
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
