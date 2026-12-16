@php
    /** @var \Vanadi\Account\Models\Move $record */
    $record->loadMissing(['company', 'partner', 'lines']);
    $productLines = $record->lines->filter(function ($l) {
        $type = $l->display_type?->value ?? $l->display_type;

        return ($type === 'product' || $type === null) && $l->product_id;
    });
@endphp
<div class="fi-page vanadi-print-move p-6 max-w-4xl mx-auto bg-white text-gray-900" style="font-family: ui-sans-serif, system-ui, sans-serif;">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
        }
        .vanadi-print-move table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        .vanadi-print-move th, .vanadi-print-move td { border-bottom: 1px solid #ddd; padding: .5rem; text-align: left; font-size: 13px; }
        .vanadi-print-move th { font-weight: 600; }
        .vanadi-print-move .right { text-align: right; }
    </style>

    <div class="no-print mb-4 flex gap-2">
        <button type="button" onclick="window.print()" class="fi-btn fi-btn-color-primary px-3 py-2 rounded bg-primary-600 text-white text-sm">Print</button>
        <a href="{{ \Vanadi\Account\Filament\Resources\Moves\MoveResource::getUrl('edit', ['record' => $record]) }}" class="fi-btn px-3 py-2 rounded border text-sm">Back</a>
    </div>

    <header class="flex justify-between gap-8 border-b pb-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $record->company->name }}</h1>
            <p class="text-sm text-gray-600 mt-1">{{ strtoupper($record->currency) }} · {{ $record->move_type->value }}</p>
        </div>
        <div class="text-right text-sm">
            <div class="text-lg font-semibold">{{ $record->name ?: 'Draft' }}</div>
            <div>Date: {{ optional($record->invoice_date ?? $record->date)->format('Y-m-d') }}</div>
            <div>State: {{ $record->state->value }}</div>
        </div>
    </header>

    <section class="mt-4 text-sm">
        <div class="font-semibold">Bill to</div>
        <div>{{ $record->partner?->name }}</div>
        @if($record->partner?->kra_pin ?? null)
            <div>PIN: {{ $record->partner->kra_pin }}</div>
        @endif
    </section>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th class="right">Qty</th>
                <th class="right">Unit</th>
                <th class="right">Subtotal</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($productLines as $line)
                <tr>
                    <td>{{ $line->name }}</td>
                    <td class="right">{{ number_format((float) $line->quantity, 2) }}</td>
                    <td class="right">{{ number_format((float) $line->price_unit, 2) }}</td>
                    <td class="right">{{ number_format((float) $line->price_subtotal, 2) }}</td>
                    <td class="right">{{ number_format((float) $line->price_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mt-4 ml-auto w-64 text-sm">
        <div class="flex justify-between"><span>Untaxed</span><span>{{ number_format((float) $record->amount_untaxed, 2) }}</span></div>
        <div class="flex justify-between"><span>Tax</span><span>{{ number_format((float) $record->amount_tax, 2) }}</span></div>
        <div class="flex justify-between font-semibold border-t mt-1 pt-1"><span>Total</span><span>{{ number_format((float) $record->amount_total, 2) }}</span></div>
        <div class="flex justify-between text-gray-600"><span>Residual</span><span>{{ number_format((float) $record->amount_residual, 2) }}</span></div>
    </div>

    @if(view()->exists('vanadi-etims::receipt'))
        @include('vanadi-etims::receipt', ['move' => $record])
    @endif
</div>
