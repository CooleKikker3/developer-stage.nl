<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Elke nacht de vacature-links controleren. Op de server moet hiervoor de scheduler draaien:
// een cronjob met "php artisan schedule:run" elke minuut (lokaal: php artisan schedule:work).
Schedule::command('vacancies:check-links')->dailyAt('03:00');

// Stage-alerts (Stagepas): elke ochtend een mail met nieuwe vacatures die passen
Schedule::command('alerts:send')->dailyAt('08:00');

// Vacatures met een verlopen sollicitatiedeadline van de kaart halen
Schedule::command('vacancies:close-expired')->dailyAt('00:05');

// Ingestuurde bedrijfswebsites ophalen (Bedrijven verzamelen in het beheer)
Schedule::command('leads:process')->everyMinute()->withoutOverlapping(10);
