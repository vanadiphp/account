<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Moves\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Vanadi\Account\Enums\DisplayType;

class LinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    protected static ?string $title = 'Journal items';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sequence')->label('#')->sortable(),
                TextColumn::make('display_type')->badge(),
                TextColumn::make('name')->limit(40),
                TextColumn::make('account.code')->label('Account'),
                TextColumn::make('product.name')->toggleable(),
                TextColumn::make('quantity')->numeric(decimalPlaces: 2)->toggleable(),
                TextColumn::make('debit')->numeric(decimalPlaces: 2),
                TextColumn::make('credit')->numeric(decimalPlaces: 2),
                TextColumn::make('balance')->numeric(decimalPlaces: 2)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sequence')
            ->paginated(false)
            ->modifyQueryUsing(fn ($query) => $query->where(function ($q): void {
                $q->whereNull('display_type')
                    ->orWhereNotIn('display_type', [
                        DisplayType::LineSection->value,
                        DisplayType::LineNote->value,
                    ]);
            }));
    }
}
