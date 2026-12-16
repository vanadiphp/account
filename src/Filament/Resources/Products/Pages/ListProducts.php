<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Products\Pages;

use Coolsam\FilamentGrid\Actions\BulkAction;
use Coolsam\FilamentGrid\Columns\BelongsToColumn;
use Coolsam\FilamentGrid\Columns\BooleanColumn;
use Coolsam\FilamentGrid\Columns\MoneyColumn;
use Coolsam\FilamentGrid\Columns\TextColumn as GridTextColumn;
use Coolsam\FilamentGrid\Concerns\HasGridListing;
use Coolsam\FilamentGrid\Grid;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Collection;
use Vanadi\Account\Filament\Resources\Products\ProductResource;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Support\SchemaColumns;

class ListProducts extends ListRecords
{
    use HasGridListing;

    protected static string $resource = ProductResource::class;

    public function grid(Grid $grid): Grid
    {
        $columns = [
            GridTextColumn::make('default_code')->label('SKU')->searchable()->optional(),
            GridTextColumn::make('name')->searchable()->sortable(),
            BelongsToColumn::make('company')->searchable(),
            MoneyColumn::make('list_price')->currency('KES'),
            BooleanColumn::make('active')->toggle(),
        ];

        if (SchemaColumns::has(Product::class, 'etims_item_cd')) {
            $columns[] = GridTextColumn::make('etims_item_cd')->label('eTIMS item')->searchable()->optional();
            $columns[] = GridTextColumn::make('etims_item_cls_cd')->label('Class')->optional();
            $columns[] = GridTextColumn::make('etims_synced_at')->label('Synced')->optional();
        }

        $grid = $grid->columns($columns)->editable()->defaultSort('name');

        if (class_exists(\Vanadi\Etims\Services\ItemSyncService::class)) {
            $grid = $grid->bulkActions([
                BulkAction::make('syncEtims')
                    ->label('Sync to eTIMS')
                    ->requiresConfirmation()
                    ->action(function (Collection $records): void {
                        $ok = 0;
                        $fail = 0;
                        $sync = app(\Vanadi\Etims\Services\ItemSyncService::class);
                        foreach ($records as $product) {
                            /** @var Product $product */
                            $result = $sync->syncProduct($product);
                            if ($result['successful'] ?? false) {
                                $ok++;
                            } else {
                                $fail++;
                            }
                        }
                        Notification::make()
                            ->title("eTIMS sync: {$ok} ok, {$fail} failed")
                            ->color($fail === 0 ? 'success' : 'warning')
                            ->send();
                    }),
            ]);
        }

        return $grid;
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
