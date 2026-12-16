<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Accounts;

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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;
use Vanadi\Account\Enums\AccountType;
use Vanadi\Account\Filament\Resources\Accounts\Pages\CreateAccount;
use Vanadi\Account\Filament\Resources\Accounts\Pages\EditAccount;
use Vanadi\Account\Filament\Resources\Accounts\Pages\ListAccounts;
use Vanadi\Account\Models\Account;

class AccountResource extends Resource
{
    protected static ?string $model = Account::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Accounting';

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Chart of accounts';

    protected static ?string $modelLabel = 'account';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('company_id')->relationship('company', 'name')->required()->searchable()->preload(),
            TextInput::make('code')->required()->maxLength(32),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('account_type')
                ->options(collect(AccountType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->name])->all())
                ->required(),
            Toggle::make('reconcile')->default(false),
            Toggle::make('deprecated')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable()->weight('medium'),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('company.name'),
                TextColumn::make('account_type')->badge(),
                IconColumn::make('reconcile')->boolean()->toggleable(),
                IconColumn::make('deprecated')->boolean()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('code')
            ->filters([
                SelectFilter::make('account_type')->options(
                    collect(AccountType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->name])->all()
                ),
            ])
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
            'index' => ListAccounts::route('/'),
            'create' => CreateAccount::route('/create'),
            'edit' => EditAccount::route('/{record}/edit'),
        ];
    }
}
