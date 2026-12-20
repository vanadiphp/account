<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Companies\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Vanadi\Account\Filament\Pages\ConfigureDocumentLayout;
use Vanadi\Account\Filament\Resources\Companies\CompanyResource;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Support\ChartTemplateRegistry;
use Vanadi\Account\Support\EtimsUi;
use Vanadi\Etims\Filament\Pages\EtimsSettings;
use Vanadi\Etims\Services\DeviceInitService;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('configureDocumentLayout')
                ->label('Configure document layout')
                ->icon('heroicon-o-swatch')
                ->url(fn (Company $record): string => ConfigureDocumentLayout::urlFor($record)),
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
            Action::make('initEtimsDevice')
                ->label('Init eTIMS device')
                ->icon('heroicon-o-cpu-chip')
                ->visible(fn (): bool => EtimsUi::enabled() && class_exists(DeviceInitService::class))
                ->form([
                    TextInput::make('device_serial')
                        ->label('Device serial (dvcSrlNo)')
                        ->required()
                        ->default(fn (Company $record): ?string => $record->etims_device_serial),
                ])
                ->action(function (array $data, Company $record): void {
                    $result = app(DeviceInitService::class)
                        ->initialize($record, $data['device_serial']);
                    $record->refresh();
                    $this->refreshFormData(['etims_cmc_key', 'etims_sdc_id', 'etims_device_serial']);
                    if ($result->successful) {
                        Notification::make()->title('eTIMS device initialised')->success()->send();
                    } else {
                        Notification::make()->title('Init failed')->body($result->error)->danger()->send();
                    }
                }),
            Action::make('openEtimsSettings')
                ->label('eTIMS settings')
                ->icon('heroicon-o-qr-code')
                ->color('gray')
                ->visible(fn (): bool => EtimsUi::enabled() && class_exists(EtimsSettings::class))
                ->url(fn (): string => EtimsSettings::getUrl()),
            DeleteAction::make(),
        ];
    }
}
