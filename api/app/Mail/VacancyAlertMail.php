<?php

namespace App\Mail;

use App\Models\VacancyAlert;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Collection;

/**
 * Stage-alert (Stagepas): nieuwe vacatures die bij de opgeslagen filters passen.
 */
class VacancyAlertMail extends Mailable
{
    public function __construct(
        public VacancyAlert $alert,
        public Collection $vacancies,
    ) {}

    public function envelope(): Envelope
    {
        $count = $this->vacancies->count();

        return new Envelope(subject: $count === 1
            ? "Nieuwe stage: {$this->vacancies->first()->title}"
            : "{$count} nieuwe stages voor \"{$this->alert->name}\"");
    }

    // Afmelden met één klik in de mailapp (Gmail, Outlook)
    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->alert->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.vacancy-alert');
    }
}
