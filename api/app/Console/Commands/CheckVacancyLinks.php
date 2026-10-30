<?php

namespace App\Console\Commands;

use App\Models\Vacancy;
use App\Services\LinkChecker;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Controleert de links van alle actieve vacatures. Draait elke nacht (zie routes/console.php).
 * Handmatig: php artisan vacancies:check-links
 */
#[Signature('vacancies:check-links')]
#[Description('Controleer of de links van actieve vacatures nog werken')]
class CheckVacancyLinks extends Command
{
    public function handle(LinkChecker $checker): int
    {
        $vacancies = Vacancy::active()->whereNotNull('url')->get();
        $problems = 0;

        $this->withProgressBar($vacancies, function (Vacancy $vacancy) use ($checker, &$problems) {
            $result = $checker->check($vacancy->url);

            $vacancy->forceFill([
                'link_checked_at' => now(),
                'link_status' => $result['status'],
                'link_detail' => $result['detail'],
            ])->saveQuietly();

            if ($vacancy->linkLooksWrong()) {
                $problems++;
            }
        });

        $this->newLine();
        $this->info("{$vacancies->count()} links gecontroleerd, {$problems} verdacht.");

        return self::SUCCESS;
    }
}
