<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Pages;

use Filament\Pages\Page;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Account\Support\DocumentLayoutSettings;
use Vanadi\Account\Support\SchemaColumns;

class PreviewDocumentLayout extends Page
{
    public const SESSION_KEY = 'vanadi.document_layout.preview';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'document-layout-preview';

    protected static ?string $title = 'Preview document layout';

    protected string $view = 'vanadi-account::document-layout-preview-page';

    public static function canAccess(): bool
    {
        return parent::canAccess() && SchemaColumns::has(Company::class, 'invoice_layout');
    }

    public function getLayout(): string
    {
        return 'vanadi-account::reports.blank';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getLayoutData(): array
    {
        return [
            'title' => 'Preview '.$this->settings()->layout->label(),
        ];
    }

    public function settings(): DocumentLayoutSettings
    {
        $payload = session(self::SESSION_KEY);
        $company = null;

        if (is_array($payload) && ! empty($payload['company_id'])) {
            $company = Company::query()->find($payload['company_id']);
        }

        $company ??= CurrentCompany::get() ?? Company::query()->latest('id')->first();

        if (is_array($payload) && isset($payload['state']) && is_array($payload['state'])) {
            return DocumentLayoutSettings::fromForm($payload['state'], $company instanceof Company ? $company : null);
        }

        return DocumentLayoutSettings::fromCompany($company instanceof Company ? $company : null);
    }
}
