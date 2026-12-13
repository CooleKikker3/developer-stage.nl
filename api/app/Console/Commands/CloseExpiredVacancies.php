<?php

namespace App\Console\Commands;

use App\Models\Vacancy;
use Illuminate\Console\Command;

/**
 * Vacatures waarvan de sollicitatiedeadline voorbij is van de kaart halen (elke nacht).
 * Ze blijven bij het bedrijf staan als "eerdere vacature".
 */
class CloseExpiredVacancies extends Command
{
    protected $signature = 'vacancies:close-expired';

    protected $description = 'Vacatures met een verlopen sollicitatiedeadline op inactief zetten';

    public function handle(): void
    {
        $closed = Vacancy::active()
            ->whereNotNull('apply_deadline')
            ->whereDate('apply_deadline', '<', today())
            ->update(['is_active' => false]);

        $this->info("{$closed} vacature(s) gesloten.");
    }
}
