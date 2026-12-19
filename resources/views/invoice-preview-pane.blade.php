@php
    /** @var \Vanadi\Account\Models\Move $move */
@endphp

<div class="vi-preview-pane">
    {!! \Vanadi\Account\Reports\ReportDocument::renderInvoice($move) !!}
</div>
<style>
    .vi-preview-pane {
        overflow: auto;
        background: #fff;
        color: #111827;
        min-width: 0;
        max-width: 100%;
        min-height: 100%;
    }
    .vi-preview-pane .o-sheet {
        width: 100%;
        max-width: 100%;
        min-height: 0;
        box-shadow: none;
    }
</style>
