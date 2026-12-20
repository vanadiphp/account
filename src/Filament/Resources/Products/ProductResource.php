<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Products;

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
use UnitEnum;
use Vanadi\Account\Filament\Forms\CompanySelect;
use Vanadi\Account\Filament\Resources\Products\Pages\CreateProduct;
use Vanadi\Account\Filament\Resources\Products\Pages\EditProduct;
use Vanadi\Account\Filament\Resources\Products\Pages\ListProducts;
use Vanadi\Account\Filament\Resources\Products\Pages\ListVendorProducts;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Account\Support\EtimsUi;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|UnitEnum|null $navigationGroup = 'Customers';

    protected static ?int $navigationSort = 4;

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
                TextInput::make('list_price')->numeric()->required()->default(0)
                    ->helperText(fn (): string => static::priceHelperText()),
                TextInput::make('standard_price')->numeric()->default(0)
                    ->helperText(fn (): string => static::priceHelperText()),
                CompanySelect::tax('sale_tax_id', 'saleTax')
                    ->default(fn (): mixed => CurrentCompany::get()?->default_sale_tax_id),
                CompanySelect::tax('purchase_tax_id', 'purchaseTax')
                    ->default(fn (): mixed => CurrentCompany::get()?->default_purchase_tax_id),
                CompanySelect::account('income_account_id', 'incomeAccount'),
                CompanySelect::account('expense_account_id', 'expenseAccount'),
                Toggle::make('active')->default(true),
            ])->columns(2),
            Section::make('Kenya / eTIMS item')
                ->visible(fn (): bool => EtimsUi::productFieldsVisible())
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
                    ->visible(fn (): bool => EtimsUi::productFieldsVisible()),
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

    public static function priceHelperText(): string
    {
        $company = CurrentCompany::get();

        if ($company?->pricesIncludeTax()) {
            return 'This price already includes tax.';
        }

        return 'Tax is added on top of this price.';
    }

    public static function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();

        foreach ($items as $item) {
            $item->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.*')
                && ! request()->routeIs(static::getRouteBaseName().'.vendor'));
        }

        return $items;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'vendor' => ListVendorProducts::route('/vendor'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
