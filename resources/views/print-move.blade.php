@php
    /** @var \Vanadi\Account\Models\Move $record */
    $layout = $record->company?->documentLayout() ?? \Vanadi\Account\Enums\InvoiceLayout::Light;
    $editUrl = null;

    try {
        if (filament()->getCurrentPanel()) {
            $editUrl = \Vanadi\Account\Filament\Resources\Moves\MovePages::url('edit', ['record' => $record]);
        }
    } catch (\Throwable) {
        $editUrl = null;
    }
@endphp

<div>
    <div class="no-print o-toolbar">
        <button type="button" class="is-primary" onclick="window.print()">Print / Save PDF</button>
        @if ($editUrl)
            <a href="{{ $editUrl }}">Back to invoice</a>
        @endif
        <span>Layout · {{ $layout->label() }}</span>
    </div>

    {!! \Vanadi\Account\Reports\ReportDocument::renderInvoice($record) !!}
</div>
