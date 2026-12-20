<?php

declare(strict_types=1);

namespace Vanadi\Account\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Vanadi\Account\Models\Move;
use Vanadi\Account\Support\CurrencyFormat;

class InvoiceMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Move $move) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Invoice '.($this->move->name ?: '#'.$this->move->id),
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<p>Please find invoice <strong>'
                .e($this->move->name ?: '#'.$this->move->id)
                .'</strong> for '
                .e(CurrencyFormat::format((string) $this->move->amount_total, $this->move->currency))
                .'.</p><p>Open your Vanadi panel to view or print the document.</p>',
        );
    }
}
