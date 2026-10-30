<?php

namespace App\Mail;

use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Bevestiging voor de student: "je sollicitatie is verstuurd".
 */
class DirectApplicationConfirmation extends Mailable
{
    /**
     * @param  array<int, string>  $sent  wat er is meegestuurd, bijv. ['CV', 'Motivatie']
     */
    public function __construct(
        public Vacancy $vacancy,
        public User $student,
        public array $sent,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Je sollicitatie bij {$this->vacancy->company->name} is verstuurd");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.direct-application-confirmation');
    }
}
