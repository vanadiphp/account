<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;
use Vanadi\Account\Enums\InvoiceLayout;
use Vanadi\Account\Enums\LayoutBackground;
use Vanadi\Account\Enums\ReportFont;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Account\Support\DocumentLayoutSettings;
use Vanadi\Account\Support\SchemaColumns;

class ConfigureDocumentLayout extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'Accounting';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Document Layout';

    protected static ?string $title = 'Configure Document Layout';

    protected static ?string $slug = 'document-layout';

    protected string $view = 'vanadi-account::document-layout';

    /** @var array<string, mixed> */
    public array $data = [];

    public ?int $companyId = null;

    public int $previewZoom = 100;

    public bool $previewFitWidth = false;

    public ?string $savedAt = null;

    public static function canAccess(): bool
    {
        return parent::canAccess() && SchemaColumns::has(Company::class, 'invoice_layout');
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function getSubheading(): string|Htmlable|null
    {
        $company = $this->company();

        if ($company === null) {
            return null;
        }

        return $company->name.' · one layout for every external report';
    }

    public function mount(): void
    {
        $company = $this->findCompany();
        $this->companyId = $company?->getKey();
        $this->form->fill(DocumentLayoutSettings::fromCompany($company)->toFormState());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('invoice_layout')
                    ->default(InvoiceLayout::Light->value)
                    ->required()
                    ->live(),
                Section::make('Colors')
                    ->description('Primary color is used for titles and totals. Secondary color is used for the information block and the bold rules.')
                    ->schema([
                        ColorPicker::make('primary_color')
                            ->label('Primary color')
                            ->required()
                            ->live(),
                        ColorPicker::make('secondary_color')
                            ->label('Secondary color')
                            ->required()
                            ->live(),
                        Select::make('report_font')
                            ->label('Font')
                            ->options(ReportFont::options())
                            ->allowHtml()
                            ->native(false)
                            ->searchable()
                            ->default(ReportFont::Lato->value)
                            ->required()
                            ->live(),
                    ])->columns(2),
                Section::make('Header and footer')
                    ->description('Printed on every external report for this company.')
                    ->schema([
                        FileUpload::make('logo_path')
                            ->label('Logo')
                            ->image()
                            ->disk('public')
                            ->directory('vanadi/company-logos')
                            ->visibility('public')
                            ->live(),
                        TextInput::make('logo_width')
                            ->label('Logo width')
                            ->numeric()
                            ->minValue(24)
                            ->maxValue(400)
                            ->default(160)
                            ->suffix('px')
                            ->live(debounce: 400),
                        TextInput::make('logo_height')
                            ->label('Logo height')
                            ->numeric()
                            ->minValue(16)
                            ->maxValue(240)
                            ->default(80)
                            ->suffix('px')
                            ->live(debounce: 400),
                        TextInput::make('report_header')
                            ->label('Company tagline')
                            ->maxLength(255)
                            ->live(debounce: 400),
                        Textarea::make('company_details')
                            ->label('Company details')
                            ->rows(4)
                            ->helperText('Address block in the report header. Leave empty to print the company name.')
                            ->live(debounce: 400),
                        Textarea::make('report_footer')
                            ->label('Footer')
                            ->rows(3)
                            ->live(debounce: 400),
                        Select::make('layout_background')
                            ->label('Layout background')
                            ->options(LayoutBackground::options())
                            ->default(LayoutBackground::Blank->value)
                            ->live(),
                        FileUpload::make('layout_background_image')
                            ->label('Background image')
                            ->image()
                            ->disk('public')
                            ->directory('vanadi/report-backgrounds')
                            ->visibility('public')
                            ->visible(fn (Get $get): bool => $get('layout_background') === LayoutBackground::Custom->value)
                            ->dehydrated(fn (Get $get): bool => $get('layout_background') === LayoutBackground::Custom->value)
                            ->live(),
                    ]),
            ])
            ->statePath('data');
    }

    public function company(): ?Company
    {
        if ($this->companyId === null) {
            return null;
        }

        return Company::query()->find($this->companyId);
    }

    public function previewSettings(): DocumentLayoutSettings
    {
        return DocumentLayoutSettings::fromForm($this->data, $this->company());
    }

    public function updated(string $property): void
    {
        if (! str_starts_with($property, 'data')) {
            return;
        }

        $this->persist();
    }

    public function selectLayout(string $layout): void
    {
        $this->data['invoice_layout'] = InvoiceLayout::resolve($layout)->value;
        $this->persist();
    }

    public function zoomOut(): void
    {
        $this->previewFitWidth = false;
        $this->previewZoom = max(50, $this->previewZoom - 25);
    }

    public function zoomIn(): void
    {
        $this->previewFitWidth = false;
        $this->previewZoom = min(200, $this->previewZoom + 25);
    }

    public function zoomReset(): void
    {
        $this->previewFitWidth = false;
        $this->previewZoom = 100;
    }

    public function toggleFitWidth(): void
    {
        $this->previewFitWidth = ! $this->previewFitWidth;
    }

    public function save(): void
    {
        if (! $this->persist()) {
            return;
        }

        Notification::make()->title('Document layout saved')->success()->send();
    }

    public function persist(): bool
    {
        $company = $this->company();

        if ($company === null) {
            Notification::make()->title('Create a company first')->danger()->send();

            return false;
        }

        foreach (['primary_color', 'secondary_color', 'report_font', 'layout_background', 'logo_width', 'logo_height'] as $column) {
            if (! SchemaColumns::has($company, $column)) {
                Notification::make()
                    ->title('Document layout settings are not installed')
                    ->body('Run the account migrations, then save again.')
                    ->danger()
                    ->send();

                return false;
            }
        }

        $this->storeUploads();

        $settings = DocumentLayoutSettings::fromForm($this->data, $company);
        $payload = [
            'invoice_layout' => $settings->layout->value,
            'primary_color' => $settings->primaryColor,
            'secondary_color' => $settings->secondaryColor,
            'report_font' => $settings->font,
            'report_header' => $settings->tagline,
            'report_footer' => $settings->footer,
            'company_details' => $settings->details,
            'logo_width' => $settings->logoWidth,
            'logo_height' => $settings->logoHeight,
            'layout_background' => $settings->background->value,
        ];

        $this->assignStoredPath($payload, 'logo_path', 'logo_path');

        if (($this->data['layout_background'] ?? null) === LayoutBackground::Custom->value) {
            $this->assignStoredPath($payload, 'layout_background_image', 'layout_background_image');
        }

        $company->forceFill($payload)->save();

        $this->savedAt = now()->format('H:i');

        return true;
    }

    private function storeUploads(): void
    {
        foreach (['logo_path', 'layout_background_image'] as $name) {
            if (! $this->isPendingUpload($this->data[$name] ?? null)) {
                continue;
            }

            $component = $this->form->getComponent(
                fn (mixed $component): bool => $component instanceof FileUpload && $component->getName() === $name,
                withHidden: true,
            );

            if (! $component instanceof FileUpload) {
                continue;
            }

            $component->saveUploadedFiles();
            $this->data[$name] = $component->getRawState();
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assignStoredPath(array &$payload, string $column, string $key): void
    {
        if (! array_key_exists($key, $this->data) || $this->isPendingUpload($this->data[$key])) {
            return;
        }

        $payload[$column] = DocumentLayoutSettings::storedPath($this->data[$key]);
    }

    private function isPendingUpload(mixed $value): bool
    {
        if (is_object($value)) {
            return true;
        }

        if (! is_array($value)) {
            return false;
        }

        foreach ($value as $item) {
            if (is_object($item)) {
                return true;
            }
        }

        return false;
    }

    public function openPreview(): void
    {
        $settings = $this->previewSettings();

        session()->put(PreviewDocumentLayout::SESSION_KEY, [
            'company_id' => $this->companyId,
            'state' => $settings->toFormState(),
        ]);

        $this->redirect(PreviewDocumentLayout::getUrl(), navigate: false);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save')
                ->icon(Heroicon::OutlinedCheck)
                ->keyBindings(['mod+s'])
                ->action(fn () => $this->save()),
            Action::make('preview')
                ->label('Preview')
                ->icon(Heroicon::OutlinedEye)
                ->action(fn () => $this->openPreview()),
        ];
    }

    public static function urlFor(Company $company): string
    {
        $url = static::getUrl();
        $join = str_contains($url, '?') ? '&' : '?';

        return $url.$join.'company='.$company->getKey();
    }

    private function findCompany(): ?Company
    {
        $requested = request()->integer('company');

        if ($requested > 0) {
            $company = Company::query()->find($requested);

            if ($company instanceof Company && $this->allows($company)) {
                return $company;
            }
        }

        return CurrentCompany::get() ?? Company::query()->latest('id')->first();
    }

    private function allows(Company $company): bool
    {
        $user = auth()->user();

        if ($user !== null && method_exists($user, 'companies')) {
            return $user->companies()->whereKey($company->getKey())->exists();
        }

        return true;
    }
}
