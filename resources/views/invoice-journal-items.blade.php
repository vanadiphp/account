@php
    /** @var \Vanadi\Account\Models\Move|null $move */
    $move = $move ?? null;
    $lines = $move?->lines ?? collect();
@endphp

<div class="vi-journal-items">
    @if (! $move || $lines->isEmpty())
        <p>Journal items appear after the invoice has lines.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Account</th>
                    <th>Label</th>
                    <th>Debit</th>
                    <th>Credit</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $line)
                    <tr>
                        <td>{{ $line->account?->code }} {{ $line->account?->name }}</td>
                        <td>{{ $line->name }}</td>
                        <td>{{ number_format((float) $line->debit, 2) }}</td>
                        <td>{{ number_format((float) $line->credit, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
