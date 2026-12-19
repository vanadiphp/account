<?php

declare(strict_types=1);

namespace Vanadi\Account\Reports;

use Vanadi\Account\Enums\DisplayType;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Enums\TaxAmountType;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Models\MoveLine;
use Vanadi\Account\Models\Tax;
use Vanadi\Account\Services\InvoiceLinePreview;
use Vanadi\Account\Support\DocumentLayoutSettings;
use Vanadi\Account\Support\EtimsUi;

/**
 * External reports share one company layout (header, footer, colors, font),
 * the same way Odoo's web.external_layout wraps every QWeb report.
 */
final class ReportDocument
{
    /**
     * @param  array<string, mixed>  $document
     */
    public static function render(DocumentLayoutSettings $settings, array $document): string
    {
        return view('vanadi-account::reports.external', [
            'settings' => $settings,
            'documentTitle' => (string) ($document['title'] ?? 'Document'),
            'documentName' => (string) ($document['name'] ?? ''),
            'addressName' => (string) ($document['addressName'] ?? ''),
            'addressLines' => array_values(array_filter(
                $document['addressLines'] ?? [],
                fn (mixed $line): bool => filled($line),
            )),
            'info' => $document['info'] ?? [],
            'lines' => $document['lines'] ?? [],
            'untaxed' => (string) ($document['untaxed'] ?? ''),
            'tax' => (string) ($document['tax'] ?? ''),
            'total' => (string) ($document['total'] ?? ''),
            'paymentTerms' => $document['paymentTerms'] ?? null,
            'paymentCommunication' => (string) ($document['paymentCommunication'] ?? ''),
            'after' => (string) ($document['after'] ?? ''),
        ])->render();
    }

    public static function renderInvoice(Move $move): string
    {
        $move->loadMissing(['company', 'partner', 'lines.product', 'lines.taxes']);

        $settings = DocumentLayoutSettings::fromCompany($move->company);
        $quoted = app(InvoiceLinePreview::class)->document($move);
        $currency = (string) ($move->currency ?: $settings->currency);

        $lines = [];
        $index = 0;

        foreach ($move->lines as $line) {
            if (! isset($quoted['rows'][$index])) {
                break;
            }

            if (! self::isQuotedLine($line)) {
                continue;
            }

            $row = $quoted['rows'][$index];
            $index++;
            $code = $line->product?->default_code;
            $name = (string) $row['name'];

            $lines[] = [
                'name' => filled($code) ? '['.$code.'] '.$name : $name,
                'detail' => null,
                'quantity' => number_format((float) $row['quantity'], 2),
                'price_unit' => number_format((float) $row['price_unit'], 2),
                'taxes' => self::taxLabel($line),
                'amount' => self::money((string) $row['subtotal'], $currency),
            ];
        }

        $partner = $move->partner;
        $addressLines = [];

        if (filled($partner?->email)) {
            $addressLines[] = (string) $partner->email;
        }

        if (filled($partner?->kra_pin)) {
            $addressLines[] = 'PIN '.$partner->kra_pin;
        } elseif (filled($partner?->vat)) {
            $addressLines[] = 'Tax ID '.$partner->vat;
        }

        $date = $move->invoice_date ?? $move->date;
        $info = [
            ['label' => self::dateLabel($move), 'value' => $date?->format('d/m/Y') ?? ''],
        ];

        if ($move->invoice_date_due !== null) {
            $info[] = ['label' => 'Due Date', 'value' => $move->invoice_date_due->format('d/m/Y')];
        }

        $after = EtimsUi::enabled($move->company)
            ? self::optionalView('vanadi-etims::receipt', ['move' => $move])
            : '';

        return self::render($settings, [
            'title' => self::documentTitle($move),
            'name' => $move->name ?: 'Draft',
            'addressName' => $partner?->name ?? '—',
            'addressLines' => $addressLines,
            'info' => $info,
            'lines' => $lines,
            'untaxed' => self::money((string) $quoted['untaxed'], $currency),
            'tax' => self::money((string) $quoted['tax'], $currency),
            'total' => self::money((string) $quoted['total'], $currency),
            'paymentCommunication' => $move->name ?: 'Draft',
            'after' => $after,
        ]);
    }

    /**
     * Odoo's layout wizard preview: the company's external layout around a fixed sample invoice.
     */
    public static function renderSample(DocumentLayoutSettings $settings): string
    {
        return self::render($settings, [
            'title' => 'Invoice INV/2023/00003',
            'name' => 'INV/2023/00003',
            'addressName' => 'Acme Corporation',
            'addressLines' => [
                '77 Santa Barbara Rd',
                'Pleasant Hill CA 94523',
                'United States',
            ],
            'info' => [
                ['label' => 'Invoice Date', 'value' => '07/08/2020'],
                ['label' => 'Due Date', 'value' => '08/07/2020'],
            ],
            'lines' => [
                [
                    'name' => '[FURN_8999] Three-Seat Sofa',
                    'detail' => 'Three Seater Sofa with Lounger in Steel Grey Colour',
                    'quantity' => '5.00',
                    'price_unit' => '1,500.00',
                    'taxes' => '15%',
                    'amount' => '$ 7,500.00',
                ],
                [
                    'name' => '[FURN_8220] Four Person Desk',
                    'detail' => 'Four person modern office workstation',
                    'quantity' => '5.00',
                    'price_unit' => '2,350.00',
                    'taxes' => '15%',
                    'amount' => '$ 11,750.00',
                ],
            ],
            'untaxed' => '$ 19,250.00',
            'tax' => '$ 2,887.50',
            'total' => '$ 22,137.50',
            'paymentTerms' => '30 Days',
            'paymentCommunication' => 'INV/2023/00003',
        ]);
    }

    private static function documentTitle(Move $move): string
    {
        $kenya = strtoupper((string) ($move->company?->country_code ?? '')) === 'KE'
            || filled($move->company?->kra_pin);

        $kind = match ($move->move_type) {
            MoveType::OutInvoice => $kenya ? 'TAX INVOICE' : 'Invoice',
            MoveType::OutRefund => $kenya ? 'CREDIT NOTE' : 'Credit note',
            MoveType::InInvoice => 'Vendor bill',
            MoveType::InRefund => 'Vendor credit note',
            default => 'Journal entry',
        };

        return $kind.' '.($move->name ?: 'Draft');
    }

    private static function dateLabel(Move $move): string
    {
        return match ($move->move_type) {
            MoveType::OutRefund => 'Credit Note Date',
            MoveType::InInvoice => 'Bill Date',
            MoveType::InRefund => 'Refund Date',
            MoveType::Entry => 'Date',
            default => 'Invoice Date',
        };
    }

    private static function isQuotedLine(MoveLine $line): bool
    {
        $type = $line->display_type;
        $value = $type instanceof DisplayType ? $type->value : $type;

        return ($value === DisplayType::Product->value || $value === null) && filled($line->product_id);
    }

    private static function taxLabel(MoveLine $line): string
    {
        $labels = $line->taxes->map(function (Tax $tax): string {
            if ($tax->amount_type === TaxAmountType::Percent) {
                $amount = rtrim(rtrim(number_format((float) $tax->amount, 2, '.', ''), '0'), '.');

                return $amount.'%';
            }

            return (string) $tax->name;
        })->filter()->values();

        return $labels->isEmpty() ? '' : $labels->implode(', ');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function optionalView(string $name, array $data): string
    {
        if (! view()->exists($name)) {
            return '';
        }

        return view($name, $data)->render();
    }

    private static function money(string $amount, string $currency): string
    {
        $formatted = number_format((float) $amount, 2);

        return trim($currency) === '' ? $formatted : $formatted.' '.$currency;
    }
}
