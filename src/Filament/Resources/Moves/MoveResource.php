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
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;
use Vanadi\Account\Enums\MoveState;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\Pages\CreateMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\EditMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\ListMoves;
use Vanadi\Account\Filament\Resources\Moves\Pages\PrintMove;
use Vanadi\Account\Filament\Resources\Moves\RelationManagers\LinesRelationManager;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Support\SchemaColumns;

class MoveResource extends Resource
{
    protected static ?string $model = Move::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Accounting';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Invoices & moves';

    protected static ?string $modelLabel = 'move';

    protected static ?string $recordTitleAttribute = 'name';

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
                BadgeColumn::make('state')->options([
                    MoveState::Draft->value => 'Draft',
                    MoveState::Posted->value => 'Posted',
                    MoveState::Cancel->value => 'Cancelled',
                ])->colors([
                    MoveState::Draft->value => 'warning',
                    MoveState::Posted->value => 'success',
                    MoveState::Cancel->value => 'danger',
                ]),
                BelongsToColumn::make('partner')->searchable()->sortable(),
                MoneyColumn::make('amount_total')->currency('KES')->sortable(),
                MoneyColumn::make('amount_residual')->currency('KES')->sortable()->optional(),
                GridTextColumn::make('etims_state')->label('eTIMS')->optional(),
                DateColumn::make('invoice_date')->sortable(),
            ])
            ->defaultSort('id', 'desc');
    }

    /**
     * @return list<Column>
     */
    public static function lineGridColumns(): array
    {
        return [
            BelongsToColumn::make('product')->searchable()->required(),
            GridTextColumn::make('name')->label('Description'),
            NumberColumn::make('quantity')->decimals(2)->default(1)->minValue(0),
            NumberColumn::make('price_unit')->label('Unit price')->decimals(2)->default(0),
            NumberColumn::make('discount')->decimals(2)->default(0)->optional(hidden: true),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Notebook::make([
                Tab::make('Invoice lines')->schema([
                    Section::make('Header')->schema([
                        Select::make('company_id')
                            ->relationship('company', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live()
                            ->disabled(fn (?Move $record): bool => $record?->isPosted() ?? false),
                        Select::make('partner_id')
                            ->relationship('partner', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->disabled(fn (?Move $record): bool => $record?->isPosted() ?? false),
                        Select::make('move_type')
                            ->options([
                                MoveType::OutInvoice->value => 'Customer invoice',
                                MoveType::OutRefund->value => 'Credit note',
                                MoveType::InInvoice->value => 'Vendor bill',
                                MoveType::InRefund->value => 'Vendor refund',
                                MoveType::Entry->value => 'Journal entry',
                            ])
                            ->required()
                            ->default(MoveType::OutInvoice->value)
                            ->disabled(fn (?Move $record): bool => $record?->isPosted() ?? false),
                        DatePicker::make('date')->required()->default(now()),
                        DatePicker::make('invoice_date')->default(now()),
                        TextInput::make('ref')->maxLength(255),
                        TextInput::make('name')->disabled()->dehydrated(false),
                        TextInput::make('state')->disabled()->dehydrated(false),
                    ])->columns(2),
                    GridField::make('invoiceLines')
                        ->label('Lines')
                        ->relationship()
                        ->reorderable('sequence')
                        ->addable()
                        ->deletable()
                        ->minimumRows(1)
                        ->visibleOn('edit')
                        ->disabled(fn (?Move $record): bool => $record?->isPosted() ?? false)
                        ->gridColumns(static::lineGridColumns()),
                    Section::make('Lines')
                        ->visibleOn('create')
                        ->schema([
                            Repeater::make('lines')
                                ->schema([
                                    Select::make('product_id')
                                        ->label('Product')
                                        ->options(fn (): array => Product::query()->orderBy('name')->pluck('name', 'id')->all())
                                        ->searchable()
                                        ->required(),
                                    TextInput::make('quantity')->numeric()->required()->default(1),
                                    TextInput::make('price_unit')->numeric()->required()->default(0),
                                ])
                                ->columns(3)
                                ->minItems(1)
                                ->defaultItems(1)
                                ->required(),
                        ]),
                ]),
                Tab::make('Other info')->schema([
                    Section::make('Totals')->schema([
                        TextInput::make('amount_untaxed')->disabled()->dehydrated(false),
                        TextInput::make('amount_tax')->disabled()->dehydrated(false),
                        TextInput::make('amount_total')->disabled()->dehydrated(false),
                        TextInput::make('amount_residual')->disabled()->dehydrated(false),
                    ])->columns(4)->visibleOn('edit'),
                    Section::make('References')->schema([
                        TextInput::make('ref')->maxLength(255)
                            ->disabled(fn (?Move $record): bool => $record?->isPosted() ?? false),
                        DatePicker::make('invoice_date_due')->label('Due date')
                            ->disabled(fn (?Move $record): bool => $record?->isPosted() ?? false),
                    ])->columns(2),
                ]),
                Tab::make('Accounting')->schema([
                    Section::make()->schema([
                        Select::make('journal_id')
                            ->relationship('journal', 'name')
                            ->searchable()
                            ->preload()
                            ->disabled(fn (?Move $record): bool => $record?->isPosted() ?? false),
                        TextInput::make('currency')->disabled()->dehydrated(false),
                        TextInput::make('name')->label('Number')->disabled()->dehydrated(false),
                        TextInput::make('state')->disabled()->dehydrated(false),
                        DatePicker::make('posted_at')->disabled()->dehydrated(false),
                    ])->columns(2),
                ]),
                Tab::make('eTIMS')->schema([
                    Section::make()->schema([
                        TextInput::make('etims_state')->disabled()->dehydrated(false),
                        TextInput::make('etims_invc_no')->label('Invc #')->disabled()->dehydrated(false),
                        TextInput::make('etims_org_invc_no')->label('Original invc #')->disabled()->dehydrated(false),
                        TextInput::make('etims_refund_reason')->label('Refund reason')->maxLength(8)
                            ->disabled(fn (?Move $record): bool => $record?->isPosted() ?? false),
                        TextInput::make('etims_cu_invoice_no')->label('CU invoice')->disabled()->dehydrated(false),
                        TextInput::make('etims_receipt_no')->label('Receipt #')->disabled()->dehydrated(false),
                        TextInput::make('etims_signature')->disabled()->dehydrated(false)->columnSpanFull(),
                        TextInput::make('etims_qr')->label('QR URL')->disabled()->dehydrated(false)->columnSpanFull(),
                        TextInput::make('etims_last_error')->label('Last error')->disabled()->dehydrated(false)->columnSpanFull(),
                    ])->columns(2),
                ])->visible(fn (): bool => SchemaColumns::has(Move::class, 'etims_state')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->placeholder('Draft')->weight('medium'),
                TextColumn::make('move_type')->badge(),
                TextColumn::make('state')->badge()->color(fn (MoveState $state): string => match ($state) {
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
                    ->visible(fn (): bool => SchemaColumns::has(Move::class, 'etims_state')),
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
        return [
            'index' => ListMoves::route('/'),
            'create' => CreateMove::route('/create'),
            'edit' => EditMove::route('/{record}/edit'),
            'print' => PrintMove::route('/{record}/print'),
        ];
    }
}
