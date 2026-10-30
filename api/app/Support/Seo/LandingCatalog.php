<?php

namespace App\Support\Seo;

use App\Enums\VacancyType;
use App\Models\Vacancy;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Welke landingspagina's bestaan er, en welke vacatures horen erbij?
 *
 * Alle actieve vacatures worden één keer geladen en daarna in het geheugen gefilterd.
 * Pagina's zonder vacatures bestaan niet (lege pagina's straft Google af); voor
 * combinaties (plaats + techniek) is minimaal MIN_COMBINED vacatures nodig.
 */
class LandingCatalog
{
    public const MIN_COMBINED = 2;

    // URL-deel => VacancyType
    public const TYPE_SLUGS = [
        'afstudeerstage' => 'graduation',
        'meewerkstage' => 'work_placement',
    ];

    private Collection $vacancies;

    public function __construct()
    {
        $this->vacancies = Vacancy::active()
            ->with(['company', 'addresses', 'tags', 'levels'])
            ->orderByDesc('verified_at')
            ->get();
    }

    public function vacancies(): Collection
    {
        return $this->vacancies;
    }

    /** Vestigingen waar een vacature plaatsvindt (geen gekoppeld = alle vestigingen van het bedrijf) */
    public static function locationsOf(Vacancy $vacancy): Collection
    {
        return $vacancy->addresses->isNotEmpty() ? $vacancy->addresses : $vacancy->company->addresses;
    }

    /** Plaatsen met vacatures: slug => naam, drukste eerst */
    public function cities(): Collection
    {
        return $this->vacancies
            ->flatMap(fn (Vacancy $vacancy) => self::locationsOf($vacancy)->pluck('city')->unique())
            ->countBy()
            ->sortDesc()
            ->keys()
            ->mapWithKeys(fn (string $city) => [Str::slug($city) => $city]);
    }

    /**
     * Techniek, niveau en soort met vacatures: ['tag' => [slug => naam], 'level' => ..., 'type' => ...]
     */
    public function dimensions(): array
    {
        $tags = $this->vacancies->flatMap->tags->unique('id')->sortBy('name')->pluck('name', 'slug');
        $levels = $this->vacancies->flatMap->levels->unique('id')->sortBy('sort_order')->pluck('name', 'slug');
        $types = collect(self::TYPE_SLUGS)
            ->filter(fn (string $type) => $this->vacancies->contains(fn (Vacancy $vacancy) => $vacancy->type->value === $type))
            ->map(fn (string $type) => VacancyType::from($type)->label());

        return ['type' => $types, 'level' => $levels, 'tag' => $tags];
    }

    /**
     * URL-delen omzetten naar een filter. /stages/utrecht, /stages/laravel, /stages/utrecht/laravel.
     * Geeft null als de pagina niet bestaat (onbekend, of te weinig vacatures).
     */
    public function resolve(array $segments): ?LandingFilter
    {
        $segments = array_values(array_filter($segments));
        $cities = $this->cities();

        $filter = match (count($segments)) {
            1 => isset($cities[$segments[0]])
                ? new LandingFilter($segments[0], $cities[$segments[0]])
                : $this->dimensionFilter($segments[0]),
            2 => isset($cities[$segments[0]]) && ($dimension = $this->dimensionFilter($segments[1]))
                ? new LandingFilter($segments[0], $cities[$segments[0]], $dimension->kind, $dimension->valueSlug, $dimension->valueName)
                : null,
            default => null,
        };

        return $filter && $this->exists($filter) ? $filter : null;
    }

    private function dimensionFilter(string $slug): ?LandingFilter
    {
        foreach ($this->dimensions() as $kind => $values) {
            if (isset($values[$slug])) {
                return new LandingFilter(kind: $kind, valueSlug: $slug, valueName: $values[$slug]);
            }
        }

        return null;
    }

    public function exists(LandingFilter $filter): bool
    {
        return $this->filter($filter)->count() >= ($filter->isCombined() ? self::MIN_COMBINED : 1);
    }

    public function filter(LandingFilter $filter): Collection
    {
        return $this->vacancies->filter(function (Vacancy $vacancy) use ($filter) {
            if ($filter->cityName && ! self::locationsOf($vacancy)->contains('city', $filter->cityName)) {
                return false;
            }

            return match ($filter->kind) {
                'tag' => $vacancy->tags->contains('slug', $filter->valueSlug),
                'level' => $vacancy->levels->contains('slug', $filter->valueSlug),
                'type' => $vacancy->type->value === self::TYPE_SLUGS[$filter->valueSlug],
                default => true,
            };
        })->values();
    }

    /**
     * Alle landingspagina's die bestaan (voor de sitemap en het overzicht).
     *
     * @return Collection<int, LandingFilter>
     */
    public function pages(): Collection
    {
        $pages = collect();

        foreach ($this->cities() as $slug => $name) {
            $pages->push(new LandingFilter($slug, $name));
        }

        foreach ($this->dimensions() as $kind => $values) {
            foreach ($values as $valueSlug => $valueName) {
                $pages->push(new LandingFilter(kind: $kind, valueSlug: $valueSlug, valueName: $valueName));

                foreach ($this->cities() as $citySlug => $cityName) {
                    $pages->push(new LandingFilter($citySlug, $cityName, $kind, $valueSlug, $valueName));
                }
            }
        }

        return $pages->filter(fn (LandingFilter $filter) => $this->exists($filter))->values();
    }
}
