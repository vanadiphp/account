<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Throwable;
use UnitEnum;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Journal;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Services\ChartInstaller;
use Vanadi\Account\Support\ChartTemplateRegistry;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Account\Support\SchemaColumns;
use Vanadi\Etims\Services\CodeListSyncService;
use Vanadi\Etims\Services\DeviceInitService;
use Vanadi\Etims\Services\ItemSyncService;

class SetupAccounting extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Accounting';

    protected static ?int $navigationSort = 99;

    protected static ?string $navigationLabel = 'Setup wizard';

    protected static ?string $title = 'Accounting setup';

    protected string $view = 'vanadi-account::setup-accounting';

    /** @var array<string, mixed> */
    public array $data = [];

    public function mount(): void
    {
        $company = CurrentCompany::get() ?? Company::query()->latest('id')->first();
        $this->form->fill([
            'company_id' => $company?->id,
            'company_name' => $company?->name,
            'currency' => $company?->currency ?: 'KES',
            'country_code' => $company?->country_code ?: 'KE',
            'template' => $company?->chart_template ?: 'ke',
            'kra_pin' => $company?->kra_pin,
            'etims_branch_id' => $company?->etims_branch_id ?: '00',
            'etims_device_serial' => $company?->etims_device_serial,
            'run_device_init' => false,
            'sync_classifications' => true,
            'auto_fiscalize' => (bool) config('vanadi-etims.auto_fiscalize', false),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    Step::make('Company')
                        ->description('Uses the current company tenant, or create one.')
                        ->schema([
                            Select::make('company_id')
                                ->label('Company')
                                ->options(fn (): array => Company::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->searchable()
                                ->nullable()
                                ->default(fn () => CurrentCompany::id())
                                ->visible(fn (): bool => CurrentCompany::get() === null)
                                ->helperText('Leave empty to create a new company below.'),
                            TextInput::make('company_name')
                                ->label('New company name')
                                ->maxLength(255)
                                ->visible(fn (): bool => CurrentCompany::get() === null && blank($this->data['company_id'] ?? null)),
                            TextInput::make('currency')->default('KES')->required()->maxLength(3),
                            TextInput::make('country_code')->default('KE')->required()->maxLength(2),
                        ]),
                    Step::make('Chart of accounts')
                        ->description('Installs journals, taxes, and default accounts.')
                        ->schema([
                            Select::make('template')
                                ->label('Chart template')
                                ->options(fn (): array => collect(app(ChartTemplateRegistry::class)->all())
                                    ->mapWithKeys(fn ($t) => [$t->code() => $t->name().' ('.$t->countryIso().')'])
                                    ->all())
                                ->required()
                                ->live(),
                            Placeholder::make('chart_hint')
                                ->label('What gets installed')
                                ->content(fn (): string => match ($this->data['template'] ?? null) {
                                    'ke' => 'Kenya CoA, sale VAT A–E (B=16%), purchase input VAT, INV/BILL/BNK/CASH journals, HQ branch 00.',
                                    'generic' => 'Generic sale/purchase journals and taxes.',
                                    default => 'Selected chart template journals, taxes, and accounts.',
                                }),
                        ]),
                    Step::make('Kenya fiscal')
                        ->description('PIN and default OSCU branch (created with the KE chart).')
                        ->schema([
                            TextInput::make('kra_pin')->label('KRA PIN')->maxLength(20)->required(),
                            TextInput::make('etims_branch_id')->label('Default branch (bhfId)')->default('00')->maxLength(8),
                            Placeholder::make('vat_summary')
                                ->label('VAT A–E (KRA)')
                                ->content('A exempt · B 16% · C zero-rated · D non-VAT · E 8%'),
                        ])
                        ->visible(fn (): bool => ($this->data['template'] ?? '') === 'ke'
                            && SchemaColumns::has(Company::class, 'kra_pin')),
                    Step::make('Verify books')
                        ->description('After finish, confirm journals and taxes exist.')
                        ->schema([
                            Placeholder::make('verify_hint')
                                ->label('Checklist')
                                ->content(function (): string {
                                    $companyId = $this->data['company_id'] ?? null;
                                    if (! $companyId) {
                                        return 'Finish will create/select the company, install the chart, then you can re-open this page to see journal/tax counts.';
                                    }

                                    $journals = Journal::query()->where('company_id', $companyId)->count();
                                    $taxes = Tax::query()->where('company_id', $companyId)->count();

                                    return "Current company: {$journals} journals, {$taxes} taxes. Re-run finish to reinstall/refresh chart fields.";
                                }),
                        ]),
                    Step::make('eTIMS device')
                        ->description('OSCU init, classifications, and auto-fiscalize.')
                        ->schema([
                            Placeholder::make('driver_warning')
                                ->label('Driver')
                                ->content(fn (): string => 'VANADI_ETIMS_DRIVER='.(string) config('vanadi-etims.driver', 'mock')
                                    .'. Use mock for CI; live only against KRA sandbox with real credentials.'),
                            TextInput::make('etims_device_serial')->label('Device serial (dvcSrlNo)')->maxLength(255),
                            Toggle::make('run_device_init')->label('Run OSCU device init now')->default(false),
                            Toggle::make('sync_classifications')->label('Sync item classifications + code lists')->default(true),
                            Toggle::make('auto_fiscalize')
                                ->label('Prefer auto-fiscalize on post')
                                ->helperText('Reminder only — set VANADI_ETIMS_AUTO_FISCALIZE=true in the host .env.'),
                        ])
                        ->visible(fn (): bool => class_exists(DeviceInitService::class)
                            && SchemaColumns::has(Company::class, 'etims_device_serial')),
                ])->submitAction(new HtmlString(Blade::render(<<<'BLADE'
                    <x-filament::button type="submit" size="sm">
                        Finish setup
                    </x-filament::button>
                BLADE))),
            ])
            ->statePath('data');
    }

    public function finish(): void
    {
        $data = $this->form->getState();

        try {
            $company = $this->resolveCompany($data);
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        app(ChartInstaller::class)->install($company, $data['template'] ?? 'generic');
        $company->refresh();

        if (SchemaColumns::has($company, 'kra_pin')) {
            $company->forceFill([
                'kra_pin' => $data['kra_pin'] ?? $company->kra_pin,
                'etims_branch_id' => $data['etims_branch_id'] ?? ($company->etims_branch_id ?: '00'),
                'etims_device_serial' => $data['etims_device_serial'] ?? $company->etims_device_serial,
            ])->save();
        }

        if (! empty($data['run_device_init']) && class_exists(DeviceInitService::class)) {
            try {
                $result = app(DeviceInitService::class)->initialize(
                    $company->fresh(),
                    $data['etims_device_serial'] ?? null,
                );
                if (! $result->successful) {
                    Notification::make()->title('Device init failed')->body($result->error)->danger()->send();
                }
            } catch (Throwable $e) {
                Notification::make()->title('Device init failed')->body($e->getMessage())->danger()->send();
            }
        }

        if (! empty($data['sync_classifications']) && class_exists(ItemSyncService::class)) {
            app(ItemSyncService::class)->syncClassifications($company->fresh());
            if (class_exists(CodeListSyncService::class)) {
                app(CodeListSyncService::class)->sync($company->fresh());
            }
        }

        $journals = Journal::query()->where('company_id', $company->id)->count();
        $taxes = Tax::query()->where('company_id', $company->id)->count();

        Notification::make()
            ->title('Setup complete for '.$company->name)
            ->body("{$journals} journals · {$taxes} taxes")
            ->success()
            ->send();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveCompany(array $data): Company
    {
        if ($tenant = CurrentCompany::get()) {
            return $tenant;
        }

        if (! empty($data['company_id'])) {
            return Company::query()->findOrFail($data['company_id']);
        }

        if (! empty($data['company_name'])) {
            $company = Company::query()->create([
                'name' => $data['company_name'],
                'currency' => $data['currency'] ?? 'KES',
                'country_code' => $data['country_code'] ?? 'KE',
            ]);

            $user = auth()->user();
            if ($user !== null && method_exists($user, 'companies')) {
                $user->companies()->syncWithoutDetaching([$company->getKey()]);
            }

            return $company;
        }

        throw new \InvalidArgumentException('Select or create a company.');
    }
}
