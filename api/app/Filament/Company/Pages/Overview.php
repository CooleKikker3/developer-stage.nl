<?php

namespace App\Filament\Company\Pages;

use App\Filament\Company\Resources\MyCompany\MyCompanyResource;
use App\Models\Company;
use App\Models\DirectApplication;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

/**
 * Startpagina van het bedrijfsportaal: hoe staat het bedrijf ervoor en wat kun je nog doen?
 */
class Overview extends Page
{
    protected string $view = 'filament.company.pages.overview';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Overzicht';

    protected static ?string $title = 'Overzicht';

    protected static ?string $slug = 'overzicht';

    protected static ?int $navigationSort = -2;

    // Tabbladen op de bewerkpagina van het bedrijf (volgorde van MyCompanyResource::getRelations())
    public const TAB_VACANCIES = 0;

    public const TAB_CONTACTS = 1;

    public const TAB_REVIEWS = 2;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isCompanyAccount();
    }

    public function getHeading(): string
    {
        return 'Welkom, '.strtok(auth()->user()->name, ' ');
    }

    #[Computed]
    public function company(): Company
    {
        return auth()->user()->company()
            ->withCount(['users', 'contactPersons', 'addresses'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->first();
    }

    /** Actieve vacatures met keurmerk, linkcheck en hoe vaak studenten ze bewaarden */
    #[Computed]
    public function vacancies(): Collection
    {
        return $this->company->vacancies()->active()->withCount(['applications', 'directApplications'])->orderBy('title')->get();
    }

    /** Sollicitaties die via "direct solliciteren" zijn binnengekomen (alle vacatures, ook inactieve) */
    #[Computed]
    public function directApplicationsCount(): int
    {
        return DirectApplication::whereIn('vacancy_id', $this->company->vacancies()->select('id'))->count();
    }

    #[Computed]
    public function unansweredReviews(): Collection
    {
        return $this->company->reviews()->whereNull('company_response')->latest()->limit(3)->get();
    }

    public function editUrl(?int $relation = null): string
    {
        $url = MyCompanyResource::getUrl();

        // Een tabblad op de bewerkpagina openen (zonder nummer: Profiel)
        return $relation === null ? $url : "{$url}?relation={$relation}";
    }

    /**
     * Wat maakt een profiel compleet? [klaar, titel, uitleg, link]
     *
     * @return array<array{done: bool, title: string, hint: string, url: string}>
     */
    #[Computed]
    public function checklist(): array
    {
        $company = $this->company;
        $vacancies = $this->vacancies;

        $items = [
            [
                'done' => filled($company->description),
                'title' => 'Vertel wie jullie zijn',
                'hint' => 'Een korte beschrijving helpt studenten kiezen.',
                'url' => $this->editUrl(),
            ],
            [
                'done' => $company->addresses_count > 0,
                'title' => 'Vestiging op de kaart',
                'hint' => 'Zonder vestiging staan jullie niet op de kaart.',
                'url' => $this->editUrl(),
            ],
            [
                'done' => $company->contactPersons()->whereNotNull('job_title')->exists(),
                'title' => 'Contactpersoon met functie',
                'hint' => 'Zo weten studenten bij wie ze moeten zijn.',
                'url' => $this->editUrl(self::TAB_CONTACTS),
            ],
            [
                'done' => $vacancies->isNotEmpty(),
                'title' => 'Minstens één actieve vacature',
                'hint' => 'Alleen bedrijven met een vacature zijn zichtbaar.',
                'url' => $this->editUrl(self::TAB_VACANCIES),
            ],
            [
                'done' => $vacancies->isNotEmpty() && $vacancies->every(fn ($vacancy) => filled($vacancy->url)),
                'title' => 'Link bij elke vacature',
                'hint' => 'Nodig voor het keurmerk "handmatig gecontroleerd".',
                'url' => $this->editUrl(self::TAB_VACANCIES),
            ],
            [
                'done' => $company->users_count > 1,
                'title' => 'Een collega in het team',
                'hint' => 'Zo blijft het bedrijf bereikbaar als iemand vertrekt.',
                'url' => Team::getUrl(),
            ],
        ];

        if ($company->reviews_count > 0) {
            $items[] = [
                'done' => ! $company->reviews()->whereNull('company_response')->exists(),
                'title' => 'Op alle reviews gereageerd',
                'hint' => 'Een reactie laat zien dat jullie feedback serieus nemen.',
                'url' => $this->editUrl(self::TAB_REVIEWS),
            ];
        }

        return $items;
    }
}
