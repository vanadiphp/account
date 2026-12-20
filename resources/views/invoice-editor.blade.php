@php
    /** @var \Vanadi\Account\Models\Move|null $move */
    $move = $move ?? null;
@endphp

<style>
    .vi-editor { margin-bottom: 0.4rem; }
    .vi-editor-meta { margin: 0; font-size: 0.82rem; opacity: 0.8; }
    .vi-lock {
        margin: 0.7rem 0 0;
        padding: 0.65rem 0.8rem;
        border-radius: 0.7rem;
        background: color-mix(in oklab, var(--warning-500, #d97706) 14%, transparent);
        font-size: 0.875rem;
    }
    .vi-journal-items table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
    .vi-journal-items th, .vi-journal-items td { padding: 0.45rem 0.5rem; text-align: left; border-bottom: 1px solid color-mix(in oklab, var(--gray-500) 18%, transparent); }
    .vi-journal-items th:nth-child(3), .vi-journal-items th:nth-child(4),
    .vi-journal-items td:nth-child(3), .vi-journal-items td:nth-child(4) { text-align: right; }
    .fg-field tfoot td[data-fg-label="Total"] { font-weight: 750; font-size: 0.95rem; }
    .fg-notebook { min-width: 0; }
    .fg-notebook .fg-scroll { overflow-x: auto; }
</style>

<div class="vi-editor">
    <p class="vi-editor-meta">
        @if (! $move || $move->isDraft())
            Draft. Add products in the grid — the total under the lines updates as each line is finished.
        @else
            {{ $move->documentStatus()->label() }}
            · {{ \Vanadi\Account\Support\CurrencyFormat::format((string) $move->amount_total, $move->currency) }}
            · residual {{ \Vanadi\Account\Support\CurrencyFormat::format((string) $move->amount_residual, $move->currency) }}
        @endif
    </p>
    @if ($move && ! $move->isDraft())
        <p class="vi-lock">{{ $move->documentStatus()->label() }} documents are locked. Customer, dates, and lines stay as they were when the draft was confirmed.</p>
    @endif
</div>
