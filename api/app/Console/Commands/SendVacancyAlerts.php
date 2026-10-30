<?php

namespace App\Console\Commands;

use App\Mail\VacancyAlertMail;
use App\Models\Vacancy;
use App\Models\VacancyAlert;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Stage-alerts (Stagepas): één mail per alert met de vacatures die er sinds de vorige mail bij kwamen.
 * Draait elke ochtend via de scheduler (routes/console.php).
 */
#[Signature('alerts:send')]
#[Description('Mail studenten met een Stagepas over nieuwe vacatures die bij hun alerts passen')]
class SendVacancyAlerts extends Command
{
    public function handle(): int
    {
        $sent = 0;

        $alerts = VacancyAlert::with('user')->get()->filter(fn (VacancyAlert $alert) => $alert->user->hasPass());

        foreach ($alerts as $alert) {
            // Eerste keer: alleen wat er sinds het aanmaken van de alert bij kwam
            $since = $alert->last_sent_at ?? $alert->created_at;

            $vacancies = Vacancy::active()
                ->where('created_at', '>', $since)
                ->with(['company.addresses', 'addresses', 'tags', 'levels'])
                ->orderBy('created_at')
                ->get()
                ->filter(fn (Vacancy $vacancy) => $alert->matches($vacancy))
                ->values();

            if ($vacancies->isNotEmpty()) {
                Mail::to($alert->user)->send(new VacancyAlertMail($alert, $vacancies));
                $sent++;
            }

            $alert->update(['last_sent_at' => now()]);
        }

        $this->info("{$sent} alert-mails verstuurd.");

        return self::SUCCESS;
    }
}
