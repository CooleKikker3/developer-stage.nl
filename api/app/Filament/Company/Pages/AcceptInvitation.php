<?php

namespace App\Filament\Company\Pages;

use App\Models\CompanyInvitation;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;

/**
 * Link uit de uitnodigingsmail: /bedrijf/uitnodiging/{code}.
 * Niet ingelogd? Dan stuurt Filament je eerst naar inloggen/registreren en daarna weer hierheen.
 */
class AcceptInvitation extends Page
{
    protected string $view = 'filament.company.pages.accept-invitation';

    protected static ?string $title = 'Uitnodiging';

    protected static bool $shouldRegisterNavigation = false;

    public string $code = '';

    public ?CompanyInvitation $invitation = null;

    public static function getRoutePath(Panel $panel): string
    {
        return '/uitnodiging/{code}';
    }

    public function mount(string $code): void
    {
        $this->code = $code;
        $this->invitation = CompanyInvitation::findByCode($code)?->load('company', 'inviter');
    }

    /**
     * Wat er aan de hand is: 'invalid', 'used', 'expired', 'wrong-account', 'other-company' of 'ok'.
     */
    public function state(): string
    {
        $user = auth()->user();

        return match (true) {
            ! $this->invitation => 'invalid',
            $this->invitation->accepted_at !== null => 'used',
            $this->invitation->expires_at->isPast() => 'expired',
            ! $this->invitation->isFor($user) => 'wrong-account',
            $user->isCompanyAccount() && $user->company_id !== $this->invitation->company_id => 'other-company',
            default => 'ok',
        };
    }

    public function accept(): void
    {
        abort_unless($this->state() === 'ok', 403);

        $this->invitation->accept(auth()->user());

        Notification::make()
            ->title("Welkom bij {$this->invitation->company->name}!")
            ->success()
            ->send();

        $this->redirect(Filament::getPanel('company')->getUrl());
    }
}
