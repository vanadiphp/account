<?php

declare(strict_types=1);

namespace Vanadi\Account\Support;

use Illuminate\Support\Facades\Storage;
use Vanadi\Account\Enums\InvoiceLayout;
use Vanadi\Account\Enums\LayoutBackground;
use Vanadi\Account\Enums\ReportFont;
use Vanadi\Account\Models\Company;

/**
 * Company-wide external report layout: the template, colors, font, and blocks
 * Odoo stores on the company and applies to every printed report.
 */
final class DocumentLayoutSettings
{
    public function __construct(
        public InvoiceLayout $layout,
        public string $primaryColor,
        public string $secondaryColor,
        public string $font,
        public ?string $tagline,
        public ?string $footer,
        public ?string $details,
        public ?string $logoPath,
        public int $logoWidth,
        public int $logoHeight,
        public LayoutBackground $background,
        public ?string $backgroundPath,
        public string $companyName,
        public string $currency,
        public ?string $vat,
        public string $vatLabel,
    ) {}

    public static function fromCompany(?Company $company): self
    {
        return new self(
            layout: $company?->documentLayout() ?? InvoiceLayout::Light,
            primaryColor: self::hex(self::attr($company, 'primary_color'), '#F1511B'),
            secondaryColor: self::hex(self::attr($company, 'secondary_color'), '#286291'),
            font: ReportFont::resolve(self::attr($company, 'report_font')),
            tagline: self::text($company, 'report_header'),
            footer: self::text($company, 'report_footer'),
            details: self::text($company, 'company_details'),
            logoPath: self::text($company, 'logo_path'),
            logoWidth: self::dimension(self::attr($company, 'logo_width'), 160, 24, 400),
            logoHeight: self::dimension(self::attr($company, 'logo_height'), 80, 16, 240),
            background: LayoutBackground::resolve(self::attr($company, 'layout_background')),
            backgroundPath: self::text($company, 'layout_background_image'),
            companyName: filled($company?->name) ? (string) $company->name : 'Your company',
            currency: filled($company?->currency) ? (string) $company->currency : 'KES',
            vat: self::text($company, 'kra_pin'),
            vatLabel: strtoupper((string) ($company?->country_code ?? '')) === 'KE' ? 'PIN' : 'Tax ID',
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromForm(array $data, ?Company $company = null): self
    {
        $base = self::fromCompany($company);

        return new self(
            layout: InvoiceLayout::resolve($data['invoice_layout'] ?? $base->layout->value),
            primaryColor: self::hex($data['primary_color'] ?? null, $base->primaryColor),
            secondaryColor: self::hex($data['secondary_color'] ?? null, $base->secondaryColor),
            font: ReportFont::resolve($data['report_font'] ?? $base->font),
            tagline: self::nullableString($data['report_header'] ?? $base->tagline),
            footer: self::nullableString($data['report_footer'] ?? $base->footer),
            details: self::nullableString($data['company_details'] ?? $base->details),
            logoPath: self::storedPath($data['logo_path'] ?? $base->logoPath),
            logoWidth: self::dimension($data['logo_width'] ?? $base->logoWidth, $base->logoWidth, 24, 400),
            logoHeight: self::dimension($data['logo_height'] ?? $base->logoHeight, $base->logoHeight, 16, 240),
            background: LayoutBackground::resolve($data['layout_background'] ?? $base->background->value),
            backgroundPath: self::storedPath($data['layout_background_image'] ?? $base->backgroundPath),
            companyName: $base->companyName,
            currency: $base->currency,
            vat: $base->vat,
            vatLabel: $base->vatLabel,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toFormState(): array
    {
        return [
            'invoice_layout' => $this->layout->value,
            'primary_color' => $this->primaryColor,
            'secondary_color' => $this->secondaryColor,
            'report_font' => $this->font,
            'report_header' => $this->tagline,
            'report_footer' => $this->footer,
            'company_details' => $this->details,
            'logo_path' => $this->logoPath,
            'logo_width' => $this->logoWidth,
            'logo_height' => $this->logoHeight,
            'layout_background' => $this->background->value,
            'layout_background_image' => $this->backgroundPath,
        ];
    }

    public function withLayout(InvoiceLayout $layout): self
    {
        $copy = clone $this;
        $copy->layout = $layout;

        return $copy;
    }

    public function withCompanyName(string $name): self
    {
        $copy = clone $this;
        $copy->companyName = $name;

        return $copy;
    }

    public function detailsBlock(): string
    {
        return filled($this->details) ? trim((string) $this->details) : $this->companyName;
    }

    public function fontFamily(): string
    {
        $font = ReportFont::tryFrom($this->font) ?? ReportFont::Lato;

        return "'".$font->value."', ".$font->genericFamily();
    }

    public function logoUrl(): ?string
    {
        return $this->publicUrl($this->logoPath);
    }

    public function logoStyle(): string
    {
        return 'width: '.$this->logoWidth.'px; height: '.$this->logoHeight.'px; object-fit: contain;';
    }

    public function backgroundUrl(): ?string
    {
        return $this->publicUrl($this->backgroundPath);
    }

    public function backgroundClass(): string
    {
        return match ($this->background) {
            LayoutBackground::Demo => 'o_layout_bg_demo',
            LayoutBackground::Geometric => 'o_layout_bg_geometric',
            default => '',
        };
    }

    public function contrast(string $hex): string
    {
        $hex = ltrim(self::hex($hex, '#000000'), '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.6 ? '#000000' : '#ffffff';
    }

    public static function hex(mixed $value, string $fallback): string
    {
        $value = trim((string) $value);

        if (preg_match('/^[0-9a-fA-F]{6}$/', $value) === 1) {
            $value = '#'.$value;
        }

        if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value) === 1) {
            return $value;
        }

        return $fallback;
    }

    public static function dimension(mixed $value, int $fallback, int $min, int $max): int
    {
        if (! is_numeric($value)) {
            return $fallback;
        }

        return max($min, min($max, (int) $value));
    }

    public static function storedPath(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function publicUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }

        try {
            $url = Storage::disk('public')->url($path);
        } catch (\Throwable) {
            return null;
        }

        $relative = parse_url($url, PHP_URL_PATH);

        return is_string($relative) && $relative !== '' ? $relative : $url;
    }

    private static function attr(?Company $company, string $column): mixed
    {
        if ($company === null || ! SchemaColumns::has($company, $column)) {
            return null;
        }

        return $company->getAttributes()[$column] ?? null;
    }

    private static function text(?Company $company, string $column): ?string
    {
        return self::nullableString(self::attr($company, $column));
    }

    private static function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
