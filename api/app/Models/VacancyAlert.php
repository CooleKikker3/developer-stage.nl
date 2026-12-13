<?php

namespace App\Models;

use App\Enums\VacancyType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * "Mail me bij nieuwe stages met deze filters." De filters hebben dezelfde vorm als op de kaart
 * (web/src/urlState.js), zodat de student ze met één klik vanaf de kaart kan opslaan.
 */
#[Fillable(['name', 'query', 'filters', 'last_sent_at'])]
class VacancyAlert extends Model
{
    /** Hoeveel alerts één student mag hebben */
    public const MAX_PER_USER = 5;

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'last_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Past deze vacature bij de alert? Zelfde regels als matchesSearch/matchesFilters op de kaart
     * (binnen een groep is één match genoeg, tussen groepen moet alles kloppen). Reistijd telt niet mee.
     */
    public function matches(Vacancy $vacancy): bool
    {
        $filters = $this->filters + ['tags' => [], 'types' => [], 'levels' => [], 'periods' => [], 'workModes' => [], 'companyTypes' => [], 'recognizedOnly' => false, 'minAllowance' => 0, 'verification' => ''];
        $anyOf = fn (array $selected, array $values) => $selected === [] || array_intersect($selected, $values) !== [];

        $matchesFilters = $anyOf($filters['tags'], $vacancy->tags->pluck('slug')->all())
            && $anyOf($filters['types'], [$vacancy->type->value])
            && $anyOf($filters['levels'], $vacancy->levels->pluck('slug')->all())
            && $anyOf($filters['periods'], $vacancy->start_periods ?? [])
            && $anyOf($filters['workModes'], [$vacancy->work_mode->value])
            && $anyOf($filters['companyTypes'], [$vacancy->company->company_type?->value])
            && (! $filters['recognizedOnly'] || $vacancy->company->recognized_training_company)
            && ($vacancy->allowance ?? 0) >= (int) $filters['minAllowance']
            && match ($filters['verification']) {
                'gold' => $vacancy->verificationLevel() === 'gold',
                'silver' => $vacancy->isVerified(),
                default => true,
            };

        if (! $matchesFilters || blank($this->query)) {
            return $matchesFilters;
        }

        $locations = $vacancy->addresses->isNotEmpty() ? $vacancy->addresses : $vacancy->company->addresses;
        $text = Str::lower(implode(' ', [
            $vacancy->company->name, $vacancy->company->description, ...$locations->pluck('city'),
            $vacancy->title, $vacancy->description, ...$vacancy->tags->pluck('name'),
        ]));

        return str_contains($text, Str::lower(trim($this->query)));
    }

    /** Leesbare samenvatting, bijv. "Laravel · Afstudeerstage · \"Utrecht\"" */
    public function summary(): string
    {
        $filters = $this->filters;
        $parts = [
            ...collect($filters['tags'] ?? [])->map(fn ($slug) => Tag::where('slug', $slug)->value('name') ?? $slug),
            ...collect($filters['types'] ?? [])->map(fn ($type) => VacancyType::tryFrom($type)?->label() ?? $type),
            ...collect($filters['levels'] ?? [])->map(fn ($slug) => EducationLevel::where('slug', $slug)->value('name') ?? $slug),
            ($filters['minAllowance'] ?? 0) > 0 ? "vanaf € {$filters['minAllowance']}" : null,
            ['gold' => 'alleen goud', 'silver' => 'goud of zilver'][$filters['verification'] ?? ''] ?? null,
            filled($this->query) ? "\"{$this->query}\"" : null,
        ];

        return collect($parts)->filter()->join(' · ') ?: 'Alle nieuwe stages';
    }

    /** Afmeldlink in de mail (werkt zonder inloggen) */
    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('alerts.unsubscribe', ['alert' => $this->id]);
    }
}
