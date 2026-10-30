<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Bevestiging (en bewijs van aankoop) na een betaalde Stagepas of bundel checks.
 */
class PurchaseConfirmation extends Mailable
{
    public function __construct(public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bedankt voor je aankoop: '.$this->product());
    }

    public function content(): Content
    {
        $total = $this->payment->amount_cents / 100;
        $excl = $total / (1 + config('site.vat_rate'));

        return new Content(markdown: 'mail.purchase-confirmation', with: [
            'product' => $this->product(),
            'total' => $total,
            'excl' => $excl,
            'vat' => $total - $excl,
        ]);
    }

    public function product(): string
    {
        return $this->payment->product === 'checks'
            ? $this->payment->checks.' extra brief- en CV-checks'
            : 'Stagepas';
    }
}
