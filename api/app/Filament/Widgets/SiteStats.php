<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Vacancies\VacancyResource;
use App\Models\Company;
use App\Models\DirectApplication;
use App\Models\Review;
use App\Models\User;
use App\Models\Vacancy;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/**
 * Hoe staat de site ervoor? Met een lijntje van de laatste 8 weken waar dat iets zegt.
 */
class SiteStats extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Cijfers';

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = 3;

    protected function getStats(): array
    {
        $active = Vacancy::active()->count();
        $verified = Vacancy::active()->where('verified_at', '>=', now()->subDays(Vacancy::SILVER_DAYS))->count();
        $gold = Vacancy::active()->where('verified_at', '>=', now()->subDays(Vacancy::GOLD_DAYS))->count();
        $students = User::query()->whereNull('company_id')->where('is_admin', false);
        $onMap = Company::whereHas('vacancies', fn (Builder $query) => $query->active())->count();
        $applications = DirectApplication::where('created_at', '>=', now()->startOfMonth())->count();

        return [
            Stat::make('Actieve vacatures', $active)
                ->description($this->newThisWeek(Vacancy::query()).' nieuw deze week')
                ->icon(Heroicon::OutlinedBriefcase)
                ->chart($this->perWeek(Vacancy::query()))
                ->color('primary')
                ->url(VacancyResource::getUrl()),
            Stat::make('Met keurmerk', $active ? round($verified / $active * 100).'%' : '–')
                ->description("{$gold} goud · ".($verified - $gold).' zilver · '.($active - $verified).' geen')
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color($active && $verified / $active >= 0.8 ? 'success' : 'warning'),
            Stat::make('Bedrijven op de kaart', $onMap)
                ->description(Company::count().' in totaal · '.Company::whereNotNull('claimed_at')->count().' beheren zichzelf')
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->url(CompanyResource::getUrl()),
            Stat::make('Studenten', (clone $students)->count())
                ->description($this->newThisWeek(clone $students).' nieuw deze week')
                ->icon(Heroicon::OutlinedAcademicCap)
                ->chart($this->perWeek(clone $students))
                ->color('primary')
                ->url(UserResource::getUrl()),
            Stat::make('Direct gesolliciteerd', $applications)
                ->description('Deze maand, via developer-stage.nl')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->chart($this->perWeek(DirectApplication::query()))
                ->color('success'),
            Stat::make('Reviews', Review::count())
                ->description(Review::count() ? 'Gemiddeld '.number_format(Review::avg('rating'), 1, ',', '').' van 5' : 'Nog geen reviews')
                ->icon(Heroicon::OutlinedStar)
                ->url(ReviewResource::getUrl()),
        ];
    }

    private function newThisWeek(Builder $query): int
    {
        return $query->where('created_at', '>=', now()->subWeek())->count();
    }

    /** @return array<int, int> aantal per week, de laatste 8 weken (oudste eerst) */
    private function perWeek(Builder $query): array
    {
        $dates = $query->where('created_at', '>=', now()->subWeeks(8))->pluck('created_at');

        return collect(range(7, 0))
            ->map(fn (int $weeksAgo) => $dates->filter(fn ($date) => $date->between(now()->subWeeks($weeksAgo + 1), now()->subWeeks($weeksAgo)))->count())
            ->all();
    }
}
