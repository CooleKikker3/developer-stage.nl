<?php

namespace App\Notifications;

use App\Filament\Company\Pages\AcceptInvitation;
use App\Models\CompanyInvitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail aan een collega: "je bent uitgenodigd om <bedrijf> te beheren op developer-stage.nl".
 */
class CompanyInvitationNotification extends Notification
{
    public function __construct(
        public CompanyInvitation $invitation,
        public string $code, // de geheime code voor in de link (in de database staat alleen de hash)
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = $this->invitation->company->name;
        $inviter = $this->invitation->inviter?->name ?? 'Een collega';

        return (new MailMessage)
            ->subject("Uitnodiging: beheer {$company} op developer-stage.nl")
            ->greeting('Hallo!')
            ->line("{$inviter} nodigt je uit om {$company} mee te beheren op developer-stage.nl.")
            ->line('Je kunt dan stagevacatures plaatsen en bijwerken en reageren op ervaringen van stagiairs.')
            ->action('Uitnodiging bekijken', AcceptInvitation::getUrl(['code' => $this->code], panel: 'company'))
            ->line('Log in of maak een account aan met dit e-mailadres ('.$this->invitation->email.').')
            ->line('De uitnodiging is '.CompanyInvitation::VALID_DAYS.' dagen geldig. Verwachtte je deze e-mail niet? Dan kun je hem negeren.')
            ->salutation('Groeten, het team van developer-stage.nl');
    }
}
