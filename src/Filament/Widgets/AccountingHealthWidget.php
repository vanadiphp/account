<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Journal;
use Vanadi\Account\Models\Product;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Account\Support\EtimsUi;
use Vanadi\Account\Support\SchemaColumns;
use Vanadi\Etims\Filament\Pages\EtimsSettings;
use Vanadi\Etims\Models\EtimsSubmission;

class AccountingHealthWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $company = CurrentCompany::get() ?? Company::query()->latest('id')->first();
        $stats = [
            Stat::make('Companies', (string) Company::query()->count()),
        ];

        if ($company === null) {
            $stats[] = Stat::make('Setup', 'Create a company')->color('warning');

            return $stats;
        }

        $stats[] = Stat::make('Chart', $company->chart_template ?: 'Not installed')
            ->description(Journal::query()->where('company_id', $company->id)->count().' journals · '
                .Tax::query()->where('company_id', $company->id)->count().' taxes')
            ->color($company->chart_template ? 'success' : 'danger');

        if (SchemaColumns::has($company, 'kra_pin')) {
            $etimsOn = EtimsUi::enabled($company);
            $etimsSettingsUrl = $etimsOn && class_exists(EtimsSettings::class)
                ? (fn (): string => EtimsSettings::getUrl())
                : null;

            $stats[] = Stat::make('KRA PIN', filled($company->kra_pin) ? 'Set' : 'Missing')
                ->color(filled($company->kra_pin) ? 'success' : 'danger')
                ->url($etimsSettingsUrl)
                ->description(filled($company->kra_pin) || ! $etimsOn ? null : 'Open eTIMS company settings');

            if ($etimsOn) {
                $stats[] = Stat::make('CMC key', filled($company->etims_cmc_key) ? 'Ready' : 'Init device')
                    ->description(filled($company->etims_sdc_id) ? 'SDC '.$company->etims_sdc_id : 'Open eTIMS company settings')
                    ->color(filled($company->etims_cmc_key) ? 'success' : 'warning')
                    ->url($etimsSettingsUrl);
            }
        }

        if (EtimsUi::productFieldsVisible()) {
            $unsynced = Product::query()
                ->where('company_id', $company->id)
                ->where(function ($q): void {
                    $q->whereNull('etims_item_cd')->orWhereNull('etims_item_cls_cd');
                })
                ->count();
            $stats[] = Stat::make('Products missing eTIMS codes', (string) $unsynced)
                ->color($unsynced === 0 ? 'success' : 'warning');
        }

        if (EtimsUi::enabled($company) && class_exists(EtimsSubmission::class)) {
            $failed = EtimsSubmission::query()
                ->where('company_id', $company->id)
                ->where('status', 'failed')
                ->count();
            $stats[] = Stat::make('Failed eTIMS outbox', (string) $failed)
                ->color($failed === 0 ? 'success' : 'danger');
        }

        return $stats;
    }
}
