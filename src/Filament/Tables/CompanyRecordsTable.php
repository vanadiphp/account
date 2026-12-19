<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Tables;

use Filament\Forms\Components\TableSelect\Livewire\TableSelectLivewireComponent;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Search more table for company-owned records.
 *
 * Filament replaces a table-select query when a relationship name is set, so the
 * advanced select clears that name and this table owns the query.
 */
class CompanyRecordsTable
{
    public static function configure(Table $table): Table
    {
        $livewire = $table->getLivewire();
        $arguments = $livewire instanceof TableSelectLivewireComponent
            ? $livewire->getTableArguments()
            : [];

        $model = $arguments['model'] ?? null;

        if (! is_string($model) || ! is_a($model, Model::class, true)) {
            return $table;
        }

        $title = is_string($arguments['titleAttribute'] ?? null) && $arguments['titleAttribute'] !== ''
            ? $arguments['titleAttribute']
            : 'name';

        $query = $model::query();
        $companyId = $arguments['companyId'] ?? null;

        if (filled($companyId)) {
            $query->where($query->qualifyColumn('company_id'), $companyId);
        }

        $names = is_array($arguments['columns'] ?? null) ? $arguments['columns'] : [$title];
        $columns = [];

        foreach ($names as $name) {
            if (! is_string($name) || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) !== 1) {
                continue;
            }

            $columns[] = TextColumn::make($name)
                ->label(self::label($name))
                ->searchable()
                ->sortable();
        }

        if ($columns === []) {
            $columns[] = TextColumn::make('name')->searchable()->sortable();
        }

        return $table->query($query)->columns($columns);
    }

    protected static function label(string $name): string
    {
        return match ($name) {
            'vat' => 'VAT',
            default => (string) Str::of($name)->headline(),
        };
    }
}
