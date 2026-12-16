<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Companies\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Vanadi\Account\Filament\Resources\Companies\CompanyResource;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Support\ChartTemplateRegistry;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('installChart')
                ->label('Install chart')
                ->icon('heroicon-o-book-open')
                ->form([
                    Select::make('template')
                        ->label('Chart template')
                        ->options(fn (): array => collect(app(ChartTemplateRegistry::class)->all())
                            ->mapWithKeys(fn ($t) => [$t->code() => $t->name().' ('.$t->countryIso().')'])
                            ->all())
                        ->required(),
                ])
                ->action(function (array $data, Company $record): void {
                    app(ChartInstaller::class)->install($record, $data['template']);
                    $record->refresh();
                    Notification::make()->title('Chart installed')->success()->send();
                }),
            DeleteAction::make(),
        ];
    }
}
