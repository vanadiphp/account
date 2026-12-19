<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves;

use BackedEnum;
use Coolsam\FilamentGrid\Columns\BadgeColumn;
use Coolsam\FilamentGrid\Columns\BelongsToColumn;
use Coolsam\FilamentGrid\Columns\Column;
use Coolsam\FilamentGrid\Columns\DateColumn;
use Coolsam\FilamentGrid\Columns\MoneyColumn;
use Coolsam\FilamentGrid\Columns\NumberColumn;
use Coolsam\FilamentGrid\Columns\TextColumn as GridTextColumn;
use Coolsam\FilamentGrid\Forms\GridField;
use Coolsam\FilamentGrid\Grid;
use Coolsam\FilamentGrid\Schemas\Notebook;
use Coolsam\FilamentGrid\Schemas\Notebook\Tab;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;
use Vanadi\Account\Enums\InvoiceStatus;
use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Forms\CompanySelect;
use Vanadi\Account\Filament\Resources\Moves\Pages\ListCreditNotes;
use Vanadi\Account\Filament\Resources\Moves\Pages\ListCustomerInvoices;
use Vanadi\Account\Filament\Resources\Moves\Pages\ListMoves;
use Vanadi\Account\Filament\Resources\Moves\Pages\ListVendorBills;
use Vanadi\Account\Filament\Resources\Moves\Pages\ListVendorRefunds;
use Vanadi\Account\Filament\Resources\Moves\Pages\PrintMove;
use Vanadi\Account\Filament\Resources\Moves\RelationManagers\LinesRelationManager;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\MoveLine;
use Vanadi\Account\Services\InvoiceLinePreview;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Account\Support\EtimsUi;
use Vanadi\Account\Support\Money;

class MoveResource extends Resource
{
    protected static ?string $model = Move::class;

    protected static ?string $slug = 'moves';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Accounting';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Journal Entries';

    protected static ?string $modelLabel = 'move';

    protected static ?string $recordTitleAttribute = 'name';

    public static function isLocked(?Move $record): bool
    {
        return $record instanceof Move && $record->exists && ! $record->isDraft();
    }

    public static function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();

        foreach ($items as $item) {
            $item->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.index'));
        }

        return $items;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $type = static::listingMoveType();

        if ($type instanceof MoveType) {
            $query->where('move_type', $type);
        }

        return $query;
    }

    public static function grid(Grid $grid): Grid
    {
        return $grid
            ->columns([
                GridTextColumn::make('name')->label('Number')->searchable()->placeholder('Draft'),
                BadgeColumn::make('move_type')->options([
                    MoveType::OutInvoice->value => 'Customer invoice',
                    MoveType::OutRefund->value => 'Credit note',
                    MoveType::InInvoice->value => 'Vendor bill',
                    MoveType::InRefund->value => 'Vendor refund',
                    MoveType::Entry->value => 'Entry',
                ]),
                BadgeColumn::make('document_status')
                    ->label('Status')
                    ->getStateUsing(fn (Move $record): string => $record->documentStatus()->value)
                    ->options(InvoiceStatus::options())
                    ->colors(InvoiceStatus::colors()),
                BelongsToColumn::make('partner')->searchable()->sortable(),
                MoneyColumn::make('amount_total')->currency(static::moneyCurrency())->sortable(),
                MoneyColumn::make('amount_residual')->currency(static::moneyCurrency())->sortable()->optional(),
                GridTextColumn::make('etims_state')->label('eTIMS')->optional()
                    ->visible(fn (): bool => EtimsUi::moveFieldsVisible()),
                DateColumn::make('invoice_date')->sortable(),
            ])
            ->defaultSort('id', 'desc');
    }

    /**
     * @return list<Column>
     */
    public static function lineGridColumns(): array
    {
        $currency = static::moneyCurrency();

        return [
            BelongsToColumn::make('product')->label('Product')->searchable()->required()->width(200),
            GridTextColumn::make('name')->label('Description'),
            NumberColumn::make('quantity')->decimals(2)->default(1)->minValue(0)->width(96),
            NumberColumn::make('price_unit')->label('Unit price')->decimals(2)->default(0)->width(120),
            NumberColumn::make('discount')->label('Disc. %')->decimals(2)->default(0)->width(88),
            MoneyColumn::make('price_total')
                ->label('Total')
                ->currency($currency)
                ->width(128)
                ->sum()
                ->getStateUsing(function (MoveLine $record, mixed $livewire): string {
                    $preview = app(InvoiceLinePreview::class);

                    return $preview->total($record, $preview->typeFrom($livewire));
                }),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            View::make('vanadi-account::invoice-editor')
                ->columnSpanFull()
                ->viewData(fn (?Move $record): array => [
                    'move' => $record instanceof Move && $record->exists ? $record : null,
                ]),
            Section::make()->schema([
                CompanySelect::partner()
                    ->label(function (Get $get, ?Move $record): string {
                        $type = $record?->move_type ?? MoveType::tryFrom((string) $get('move_type'));

                        return in_array($type, [MoveType::InInvoice, MoveType::InRefund], true)
                            ? 'Vendor'
                            : 'Customer';
                    })
                    ->required()
                    ->disabled(fn (?Move $record): bool => static::isLocked($record)),
                DatePicker::make('invoice_date')->label('Invoice date')->default(now())
                    ->disabled(fn (?Move $record): bool => static::isLocked($record)),
                DatePicker::make('invoice_date_due')->label('Due date')
                    ->disabled(fn (?Move $record): bool => static::isLocked($record)),
                CompanySelect::journal()
                    ->disabled(fn (?Move $record): bool => static::isLocked($record)),
                Select::make('move_type')
                    ->label('Type')
                    ->options([
                        MoveType::OutInvoice->value => 'Customer invoice',
                        MoveType::OutRefund->value => 'Credit note',
                        MoveType::InInvoice->value => 'Vendor bill',
                        MoveType::InRefund->value => 'Vendor refund',
                        MoveType::Entry->value => 'Journal entry',
                    ])
                    ->required()
                    ->default(MoveType::OutInvoice->value)
                    ->disabled(fn (?Move $record): bool => static::isLocked($record)),
            ])->columns(['default' => 1, 'md' => 2]),
            Notebook::make([
                Tab::make('Invoice lines')->schema([
                    static::lineGrid('create'),
                    static::lineGrid('edit'),
                    Section::make('Totals')
                        ->visible(fn (?Move $record): bool => $record?->isPosted() ?? false)
                        ->schema([
                            static::moneyTotalInput('amount_untaxed', 'Untaxed'),
                            static::moneyTotalInput('amount_tax', 'Tax'),
                            static::moneyTotalInput('amount_total', 'Total'),
                            static::moneyTotalInput('amount_residual', 'Amount due'),
                        ])->columns(4),
                ]),
                Tab::make('Journal items')->schema([
                    View::make('vanadi-account::invoice-journal-items')
                        ->columnSpanFull()
                        ->viewData(fn (?Move $record): array => [
                            'move' => $record instanceof Move && $record->exists
                                ? $record->loadMissing(['lines.account'])
                                : null,
                        ]),
                ]),
                Tab::make('Other info')->schema([
                    Section::make()->schema([
                        DatePicker::make('date')->label('Accounting date')->required()->default(now())
                            ->disabled(fn (?Move $record): bool => static::isLocked($record)),
                        TextInput::make('ref')->label('Reference')->maxLength(255)
                            ->disabled(fn (?Move $record): bool => static::isLocked($record)),
                        TextInput::make('currency')->disabled()->dehydrated(false),
                        TextInput::make('name')->label('Number')->disabled()->dehydrated(false),
                        TextInput::make('state')->disabled()->dehydrated(false),
                        DatePicker::make('posted_at')->disabled()->dehydrated(false),
                        TextInput::make('etims_state')->disabled()->dehydrated(false)
                            ->visible(fn (): bool => EtimsUi::moveFieldsVisible()),
                        TextInput::make('etims_invc_no')->label('Invc #')->disabled()->dehydrated(false)
                            ->visible(fn (): bool => EtimsUi::moveFieldsVisible()),
                        TextInput::make('etims_org_invc_no')->label('Original invc #')->disabled()->dehydrated(false)
                            ->visible(fn (): bool => EtimsUi::moveFieldsVisible()),
                        TextInput::make('etims_refund_reason')->label('Refund reason')->maxLength(8)
                            ->disabled(fn (?Move $record): bool => static::isLocked($record))
                            ->visible(fn (): bool => EtimsUi::moveFieldsVisible()),
                        TextInput::make('etims_cu_invoice_no')->label('CU invoice')->disabled()->dehydrated(false)
                            ->visible(fn (): bool => EtimsUi::moveFieldsVisible()),
                        TextInput::make('etims_receipt_no')->label('Receipt #')->disabled()->dehydrated(false)
                            ->visible(fn (): bool => EtimsUi::moveFieldsVisible()),
                        TextInput::make('etims_signature')->disabled()->dehydrated(false)->columnSpanFull()
                            ->visible(fn (): bool => EtimsUi::moveFieldsVisible()),
                        TextInput::make('etims_qr')->label('QR URL')->disabled()->dehydrated(false)->columnSpanFull()
                            ->visible(fn (): bool => EtimsUi::moveFieldsVisible()),
                        TextInput::make('etims_last_error')->label('Last error')->disabled()->dehydrated(false)->columnSpanFull()
                            ->visible(fn (): bool => EtimsUi::moveFieldsVisible()),
                    ])->columns(2),
                ]),
            ]),
        ]);
    }

    public static function lineGrid(string $operation): GridField
    {
        $field = GridField::make($operation === 'create' ? 'lines' : 'invoiceLines')
            ->label('Invoice lines')
            ->helperText('Totals include each product’s tax and update when you finish a line.')
            ->reorderable('sequence')
            ->addable()
            ->deletable()
            ->minimumRows(3)
            ->autosave()
            ->visibleOn($operation)
            ->columnSpanFull()
            ->gridColumns(static::lineGridColumns());

        if ($operation === 'create') {
            return $field->lineModel(MoveLine::class);
        }

        return $field
            ->relationship()
            ->disabled(fn (?Move $record): bool => static::isLocked($record));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->placeholder('Draft')->weight('medium'),
                TextColumn::make('move_type')->badge(),
                TextColumn::make('document_status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Move $record): string => $record->documentStatus()->value)
                    ->formatStateUsing(fn (Move $record): string => $record->documentStatus()->label())
                    ->color(fn (Move $record): string => $record->documentStatus()->color()),
                TextColumn::make('state')
                    ->label('Ledger')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->color(fn (MoveState $state): string => match ($state) {
                        MoveState::Posted => 'success',
                        MoveState::Cancel => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('partner.name')->searchable(),
                TextColumn::make('amount_total')->numeric(decimalPlaces: 2)->sortable(),
                TextColumn::make('amount_residual')->numeric(decimalPlaces: 2)->toggleable(),
                TextColumn::make('etims_state')
                    ->label('eTIMS')
                    ->badge()
                    ->toggleable()
                    ->visible(fn (): bool => EtimsUi::moveFieldsVisible()),
                TextColumn::make('invoice_date')->date()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('state')->options(collect(MoveState::cases())->mapWithKeys(fn ($c) => [$c->value => $c->name])->all()),
                SelectFilter::make('move_type')->options(collect(MoveType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->name])->all()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn (Move $record): bool => $record->isDraft()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            LinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        $create = MovePages::createPage();
        $edit = MovePages::editPage();

        return [
            'index' => ListMoves::route('/'),
            'invoices' => ListCustomerInvoices::route('/invoices'),
            'credit-notes' => ListCreditNotes::route('/credit-notes'),
            'bills' => ListVendorBills::route('/bills'),
            'refunds' => ListVendorRefunds::route('/refunds'),
            'create' => $create::route('/create'),
            'edit' => $edit::route('/{record}/edit'),
            'print' => PrintMove::route('/{record}/print'),
        ];
    }

    protected static function moneyTotalInput(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->disabled()
            ->dehydrated(false)
            ->formatStateUsing(fn (mixed $state): ?string => filled($state) ? Money::round((string) $state) : null);
    }

    protected static function moneyCurrency(): string
    {
        $currency = CurrentCompany::get()?->currency;

        return filled($currency) ? strtoupper((string) $currency) : 'KES';
    }

    public static function listingMoveType(): ?MoveType
    {
        $route = (string) request()->route()?->getName();

        return match (true) {
            str_ends_with($route, '.invoices') => MoveType::OutInvoice,
            str_ends_with($route, '.credit-notes') => MoveType::OutRefund,
            str_ends_with($route, '.bills') => MoveType::InInvoice,
            str_ends_with($route, '.refunds') => MoveType::InRefund,
            default => MoveType::tryFrom((string) request()->query('move_type')),
        };
    }
}
