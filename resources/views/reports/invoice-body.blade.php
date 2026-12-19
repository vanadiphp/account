<div id="informations" class="o_informations">
    @foreach ($info as $item)
        <div>
            <strong>{{ $item['label'] }}</strong>
            <div>{{ $item['value'] }}</div>
        </div>
    @endforeach
</div>

<table class="o_main_table" name="invoice_line_table">
    <thead>
        <tr>
            <th>Description</th>
            <th class="text-end">Quantity</th>
            <th class="text-end">Unit Price</th>
            <th class="text-end">Taxes</th>
            <th class="text-end">Amount</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($lines as $line)
            <tr>
                <td>
                    <span>{{ $line['name'] }}</span>
                    @if (filled($line['detail'] ?? null))
                        <br><span class="o_line_muted">{{ $line['detail'] }}</span>
                    @endif
                </td>
                <td class="text-end">{{ $line['quantity'] }}</td>
                <td class="text-end">{{ $line['price_unit'] }}</td>
                <td class="text-end">{{ $line['taxes'] }}</td>
                <td class="text-end">{{ $line['amount'] }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5">No invoice lines yet.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div id="total" class="o_totals_wrap">
    <table class="o_total_table">
        <tbody>
            <tr class="o_subtotal">
                <td><strong>Untaxed Amount</strong></td>
                <td class="text-end">{{ $untaxed }}</td>
            </tr>
            <tr class="o_taxes">
                <td>Tax</td>
                <td class="text-end">{{ $tax }}</td>
            </tr>
            <tr class="o_total">
                <td><strong>Total</strong></td>
                <td class="text-end"><strong>{{ $total }}</strong></td>
            </tr>
        </tbody>
    </table>
</div>

<div id="payment_term" class="o_payment">
    @if (filled($paymentTerms ?? null))
        <p>Payment terms: {{ $paymentTerms }}</p>
    @endif
    @if (filled($paymentCommunication ?? null))
        <p>Payment Communication: <b>{{ $paymentCommunication }}</b></p>
    @endif
</div>
