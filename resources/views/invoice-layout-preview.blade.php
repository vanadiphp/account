@php
    /** @var \Vanadi\Account\Enums\InvoiceLayout $layout */
    $settings = \Vanadi\Account\Support\DocumentLayoutSettings::fromCompany(null)
        ->withLayout($layout)
        ->withCompanyName($companyName ?? 'Your company');
@endphp
<div class="vi-layout-preview">
    <div class="vi-preview-caption">
        <strong>{{ $layout->label() }}</strong>
        <span>{{ $layout->description() }}</span>
    </div>
    <div class="vi-preview-frame">
        <div class="vi-preview-scale">
            {!! \Vanadi\Account\Reports\ReportDocument::renderSample($settings) !!}
        </div>
    </div>
</div>
<style>
    .vi-preview-frame { background: #e9ecef; border-radius: 12px; padding: 0.75rem; overflow: auto; max-height: 640px; }
    .vi-preview-scale { width: 210mm; zoom: 0.55; }
    .vi-preview-caption { display: flex; justify-content: space-between; gap: 1rem; align-items: baseline; margin-bottom: 0.55rem; font-size: 0.85rem; }
    .vi-preview-caption span { color: #5c6578; }
</style>
