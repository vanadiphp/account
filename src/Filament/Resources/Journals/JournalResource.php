<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Journals;

use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;
use Vanadi\Account\Enums\JournalType;
use Vanadi\Account\Filament\Resources\Journals\Pages\CreateJournal;
use Vanadi\Account\Filament\Resources\Journals\Pages\EditJournal;
use Vanadi\Account\Filament\Resources\Journals\Pages\ListJournals;
use Vanadi\Account\Models\Journal;

class JournalResource extends Resource
{
    protected static ?string $model = Journal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Accounting';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('company_id')->relationship('company', 'name')->required()->searchable()->preload(),
            TextInput::make('code')->required()->maxLength(16),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('type')
                ->options(collect(JournalType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->name])->all())
                ->required(),
            Select::make('default_account_id')
                ->relationship('defaultAccount', 'name')
                ->searchable()
                ->preload(),
            TextInput::make('sequence_prefix')->maxLength(32),
            TextInput::make('sequence_next')->numeric()->default(1)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->badge()->sortable(),
                TextColumn::make('name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('company.name'),
                TextColumn::make('type')->badge(),
                TextColumn::make('defaultAccount.name')->label('Default account')->toggleable(),
                TextColumn::make('sequence_next')->label('Next #'),
            ])
            ->defaultSort('code')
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
            'index' => ListJournals::route('/'),
            'create' => CreateJournal::route('/create'),
            'edit' => EditJournal::route('/{record}/edit'),
        ];
    }
}
