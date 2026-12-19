<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Products\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Vanadi\Account\Filament\Resources\Products\ProductResource;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Support\EtimsUi;
use Vanadi\Etims\Services\ItemSyncService;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncEtimsItem')
                ->label('Sync to eTIMS')
                ->icon('heroicon-o-cloud-arrow-up')
                ->visible(fn (): bool => EtimsUi::enabled() && class_exists(ItemSyncService::class))
                ->action(function (Product $record): void {
                    $result = app(ItemSyncService::class)->syncProduct($record);
                    $record->refresh();
                    $this->refreshFormData(['etims_item_cd', 'etims_synced_at']);
                    if ($result['successful'] ?? false) {
                        Notification::make()->title('Product registered with eTIMS')->success()->send();
                    } else {
                        Notification::make()
                            ->title('eTIMS item sync failed')
                            ->body($result['error'] ?? 'Unknown error')
                            ->danger()
                            ->send();
                    }
                }),
            DeleteAction::make(),
        ];
    }
}
