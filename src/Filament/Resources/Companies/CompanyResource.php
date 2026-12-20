<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Companies;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;
use Vanadi\Account\Enums\InvoiceLayout;
use Vanadi\Account\Filament\Forms\CompanySelect;
use Vanadi\Account\Filament\Pages\ConfigureDocumentLayout;
use Vanadi\Account\Filament\Resources\Companies\Pages\CreateCompany;
use Vanadi\Account\Filament\Resources\Companies\Pages\EditCompany;
use Vanadi\Account\Filament\Resources\Companies\Pages\ListCompanies;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Support\EtimsUi;
use Vanadi\Account\Support\SchemaColumns;
use Vanadi\Account\Support\WorldCatalog;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    /** Companies are the tenants — do not scope this resource to the current company. */
    protected static bool $isScopedToTenant = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Company')->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('slug')->maxLength(255)->unique(ignoreRecord: true)
                    ->helperText('Used in panel URLs when multi-company tenancy is enabled.'),
                Select::make('currency')
                    ->options(fn (?Company $record): array => static::currencyChoices($record?->currency))
                    ->searchable()
                    ->required()
                    ->default(fn (): string => WorldCatalog::installationCurrency()),
                Select::make('country_code')
                    ->label('Country')
                    ->options(fn (): array => static::countryChoices())
                    ->searchable()
                    ->default('KE'),
                TextInput::make('chart_template')->disabled()->dehydrated(false)
                    ->helperText('Use Install chart or the Setup wizard.'),
            ])->columns(2),
            Section::make('Tax settings')
                ->description('Default taxes for new products, and whether product prices already include tax.')
                ->schema([
                    CompanySelect::tax('default_sale_tax_id', 'defaultSaleTax')
                        ->label('Default sale tax')
                        ->helperText('Applied to new products and to customer invoices when the product has no sale tax.'),
                    CompanySelect::tax('default_purchase_tax_id', 'defaultPurchaseTax')
                        ->label('Default purchase tax')
                        ->helperText('Applied to new products and to vendor bills when the product has no purchase tax.'),
                    Select::make('prices_include_tax')
                        ->label('Product prices')
                        ->options([
                            0 => 'Tax exclusive',
                            1 => 'Tax inclusive',
                        ])
                        ->default(0)
                        ->required()
                        ->visible(fn (): bool => SchemaColumns::has(Company::class, 'prices_include_tax'))
                        ->formatStateUsing(fn (mixed $state): int => $state ? 1 : 0)
                        ->dehydrateStateUsing(fn (mixed $state): bool => (bool) (int) $state)
                        ->helperText('Tax exclusive adds tax on top of the product price. Tax inclusive treats the product price as already including tax.')
                        ->columnSpanFull(),
                ])->columns(2),
            Section::make('Accounting defaults')->schema([
                CompanySelect::account('income_account_id', 'incomeAccount')->label('Income account'),
                CompanySelect::account('expense_account_id', 'expenseAccount')->label('Expense account'),
                CompanySelect::account('account_receivable_id', 'accountReceivable')->label('Receivable account'),
                CompanySelect::account('account_payable_id', 'accountPayable')->label('Payable account'),
            ])->columns(2),
            Section::make('Document layout')
                ->description('One external layout for every report of this company: invoices, credit notes, and bills. Colors, font, logo, and the preview live under Document Layout.')
                ->visible(fn (): bool => SchemaColumns::has(Company::class, 'invoice_layout'))
                ->schema([
                    Placeholder::make('document_layout_summary')
                        ->label('Layout')
                        ->content(fn (?Company $record): string => $record === null
                            ? InvoiceLayout::Light->label()
                            : $record->documentLayout()->label().' · '.$record->documentSettings()->primaryColor),
                ]),
            Section::make('Kenya fiscal')
                ->description(fn (): string => EtimsUi::enabled()
                    ? 'Taxpayer identity and default OSCU branch. Prefer eTIMS → Company settings while working in the accounting panel.'
                    : 'Taxpayer identity for Kenya invoices.')
                ->visible(fn (): bool => SchemaColumns::has(Company::class, 'kra_pin'))
                ->schema([
                    TextInput::make('kra_pin')
                        ->label('KRA PIN')
                        ->maxLength(20)
                        ->helperText('Required before Sync from KRA. e.g. P000000000X'),
                    TextInput::make('etims_branch_id')->label('Default branch (bhfId)')->maxLength(8)->default('00')
                        ->visible(fn (): bool => EtimsUi::enabled()),
                ])->columns(2),
            Section::make('eTIMS device')
                ->description('Filled by OSCU selectInitOsdcInfo — use Init eTIMS device or eTIMS → Company settings. Do not paste production CMC keys into git.')
                ->visible(fn (): bool => EtimsUi::deviceFieldsVisible())
                ->schema([
                    TextInput::make('etims_device_serial')->label('Device serial')->maxLength(255),
                    TextInput::make('etims_sdc_id')->label('SDC ID')->maxLength(255)->disabled()->dehydrated(false),
                    TextInput::make('etims_cmc_key')->label('CMC key')->password()->revealable(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('slug')->toggleable()->searchable(),
                TextColumn::make('currency')->badge(),
                TextColumn::make('country_code')->label('Country'),
                TextColumn::make('chart_template')->placeholder('—'),
                TextColumn::make('invoice_layout')
                    ->label('Layout')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => InvoiceLayout::resolve($state)->label())
                    ->toggleable()
                    ->visible(fn (): bool => SchemaColumns::has(Company::class, 'invoice_layout')),
                TextColumn::make('kra_pin')
                    ->label('PIN')
                    ->toggleable()
                    ->visible(fn (): bool => SchemaColumns::has(Company::class, 'kra_pin')),
                TextColumn::make('updated_at')->dateTime()->since()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->recordActions([
                Action::make('documentLayout')
                    ->label('Document layout')
                    ->icon('heroicon-o-swatch')
                    ->url(fn (Company $record): string => ConfigureDocumentLayout::urlFor($record))
                    ->visible(fn (): bool => SchemaColumns::has(Company::class, 'invoice_layout')),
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
        $user = auth()->user();

        if ($user !== null && method_exists($user, 'companies')) {
            $query->whereIn(
                $query->getModel()->getQualifiedKeyName(),
                $user->companies()->select($query->getModel()->getQualifiedKeyName()),
            );
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCompanies::route('/'),
            'create' => CreateCompany::route('/create'),
            'edit' => EditCompany::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function currencyChoices(?string $include = null): array
    {
        $options = WorldCatalog::currencyOptions($include);

        if ($options !== []) {
            return $options;
        }

        $code = strtoupper((string) ($include ?: WorldCatalog::installationCurrency()));

        return [$code => $code];
    }

    /**
     * @return array<string, string>
     */
    public static function countryChoices(): array
    {
        $options = WorldCatalog::countryOptions();

        return $options !== [] ? $options : ['KE' => 'Kenya'];
    }
}
