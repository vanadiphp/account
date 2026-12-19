@php
    $settings = $this->settings();
    $backUrl = null;

    try {
        if (filament()->getCurrentPanel()) {
            $backUrl = \Vanadi\Account\Filament\Pages\ConfigureDocumentLayout::getUrl();
        }
    } catch (\Throwable) {
        $backUrl = null;
    }
@endphp

<div>
    <div class="no-print o-toolbar">
        @if ($backUrl)
            <a href="{{ $backUrl }}">Back to document layout</a>
        @endif
        <button type="button" class="is-primary" onclick="window.print()">Print / Save PDF</button>
        <span>{{ $settings->companyName }} · {{ $settings->layout->label() }}</span>
    </div>

    {!! \Vanadi\Account\Reports\ReportDocument::renderSample($settings) !!}
</div>
