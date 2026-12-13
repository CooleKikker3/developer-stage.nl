<?php

namespace App\Console\Commands;

use App\Models\Vacancy;
use Illuminate\Console\Command;

/**
 * Vacatures van de kaart halen als de sollicitatiedeadline 2 dagen voorbij is (elke nacht).
 * Die marge is er omdat bedrijven vaak nog een paar dagen sollicitaties aannemen.
 * Ze blijven bij het bedrijf staan als "eerdere vacature".
 */
class CloseExpiredVacancies extends Command
{
    /** Zoveel dagen na de deadline blijft de vacature nog staan */
    public const GRACE_DAYS = 2;

    protected $signature = 'vacancies:close-expired';

    protected $description = 'Vacatures 2 dagen na de sollicitatiedeadline op inactief zetten';

    public function handle(): void
    {
        $closed = Vacancy::active()
            ->whereNotNull('apply_deadline')
            ->whereDate('apply_deadline', '<', today()->subDays(self::GRACE_DAYS))
            ->update(['is_active' => false]);

        $this->info("{$closed} vacature(s) gesloten.");
    }
}
