<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\VerifyVacancies;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\CompanyClaims\CompanyClaimResource;
use App\Filament\Resources\Reports\ReportResource;
use App\Filament\Resources\Vacancies\VacancyResource;
use App\Filament\Resources\VacancySubmissions\VacancySubmissionResource;
use App\Models\Address;
use App\Models\CompanyClaim;
use App\Models\Report;
use App\Models\Vacancy;
use App\Models\VacancySubmission;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Bovenaan het dashboard: wat er nu moet gebeuren, met een knop erheen.
 */
class TodoOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Te doen';

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = 3;

    protected function getStats(): array
    {
        return [
            $this->task(
                'Open meldingen',
                Report::open()->count(),
                'Gebruikers melden een fout of een nepvacature',
                ReportResource::getUrl(),
                Heroicon::OutlinedFlag,
                urgent: true,
            ),
            $this->task(
                'Vacatures controleren',
                Vacancy::active()->needsVerification()->count(),
                'Zonder gouden keurmerk',
                VerifyVacancies::getUrl(),
                Heroicon::OutlinedCheckBadge,
            ),
            $this->task(
                'Kapotte links',
                Vacancy::active()->whereIn('link_status', ['broken', 'redirected'])->count(),
                'Gevonden door de nachtelijke linkcheck',
                VacancyResource::getUrl(parameters: ['filters' => ['link_status' => ['value' => 'broken']]]),
                Heroicon::OutlinedLinkSlash,
                urgent: true,
            ),
            $this->task(
                'Bedrijfsclaims',
                CompanyClaim::pending()->count(),
                'Bedrijven die hun profiel willen beheren',
                CompanyClaimResource::getUrl(),
                Heroicon::OutlinedBuildingStorefront,
            ),
            $this->task(
                'Ingestuurde vacatures',
                VacancySubmission::pending()->count(),
                'Doorgegeven door studenten en bedrijven',
                VacancySubmissionResource::getUrl(),
                Heroicon::OutlinedInboxArrowDown,
            ),
            $this->task(
                'Adressen die niet kloppen',
                Address::companiesWithWrongAddresses()->count(),
                'Bedrijven met een vestiging zonder geldige postcode of huisnummer',
                CompanyResource::getUrl(parameters: ['filters' => ['wrong_address' => ['isActive' => true]]]),
                Heroicon::OutlinedMapPin,
            ),
        ];
    }

    private function task(string $label, int $count, string $hint, string $url, Heroicon $icon, bool $urgent = false): Stat
    {
        return Stat::make($label, $count ?: 'Klaar')
            ->description($count ? $hint : 'Niets te doen')
            ->descriptionIcon($count ? Heroicon::OutlinedArrowRight : Heroicon::OutlinedCheckCircle)
            ->icon($icon)
            ->color($count ? ($urgent ? 'danger' : 'warning') : 'success')
            ->url($count ? $url : null);
    }
}
