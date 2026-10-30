<?php

namespace App\Support\Seo;

use App\Enums\WorkMode;
use App\Models\Address;
use App\Models\Company;
use App\Models\Vacancy;
use App\Support\SeoUrls;

/**
 * Gestructureerde gegevens (schema.org, JSON-LD) voor zoekmachines.
 * - JobPosting: vacatures in Google for Jobs
 * - EmployerAggregateRating: sterren uit de reviews van stagiairs
 * - BreadcrumbList en FAQPage: duidelijke structuur voor Google en AI-assistenten
 */
class StructuredData
{
    /** Zo lang geldt een vacature na de laatste controle (of na plaatsing) als "nog open" */
    private const VALID_DAYS = 60;

    public static function jobPosting(Vacancy $vacancy): array
    {
        $company = $vacancy->company;
        $locations = LandingCatalog::locationsOf($vacancy);
        $since = $vacancy->verified_at ?? $vacancy->created_at;
        $validThrough = $since->copy()->addDays(self::VALID_DAYS);

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => $vacancy->title,
            'description' => self::jobDescription($vacancy),
            'datePosted' => $vacancy->created_at->toDateString(),
            'employmentType' => 'INTERN',
            'industry' => 'Softwareontwikkeling',
            'url' => SeoUrls::vacancy($vacancy),
            'identifier' => ['@type' => 'PropertyValue', 'name' => 'developer-stage.nl', 'value' => (string) $vacancy->id],
            'hiringOrganization' => array_filter([
                '@type' => 'Organization',
                'name' => $company->name,
                'sameAs' => $company->website,
                'url' => SeoUrls::company($company),
            ]),
            'jobLocation' => $locations->map(fn (Address $address) => self::place($address))->values()->all(),
            'directApply' => $vacancy->acceptsDirectApplications(),
        ];

        // Alleen als de datum nog in de toekomst ligt; anders ziet Google de vacature als verlopen
        if ($validThrough->isFuture()) {
            $data['validThrough'] = $validThrough->toIso8601String();
        }

        if ($vacancy->work_mode === WorkMode::Remote) {
            $data['jobLocationType'] = 'TELECOMMUTE';
            $data['applicantLocationRequirements'] = ['@type' => 'Country', 'name' => 'Nederland'];
        }

        if ($vacancy->allowance) {
            $data['baseSalary'] = [
                '@type' => 'MonetaryAmount',
                'currency' => 'EUR',
                'value' => ['@type' => 'QuantitativeValue', 'value' => $vacancy->allowance, 'unitText' => 'MONTH'],
            ];
        }

        if ($vacancy->tags->isNotEmpty()) {
            $data['skills'] = $vacancy->tags->pluck('name')->join(', ');
        }

        if ($vacancy->levels->isNotEmpty()) {
            $data['educationRequirements'] = $vacancy->levels->map(fn ($level) => [
                '@type' => 'EducationalOccupationalCredential',
                'credentialCategory' => $level->name,
            ])->all();
        }

        return $data;
    }

    // Google wil een omschrijving in HTML, met alle belangrijke informatie erin
    private static function jobDescription(Vacancy $vacancy): string
    {
        $parts = [];
        if ($vacancy->description) {
            $parts[] = '<p>'.nl2br(e($vacancy->description)).'</p>';
        }

        $facts = array_filter([
            'Soort stage' => $vacancy->type->label(),
            'Opleidingsniveau' => $vacancy->levels->pluck('name')->join(', '),
            'Technieken' => $vacancy->tags->pluck('name')->join(', '),
            'Werkvorm' => $vacancy->work_mode->label(),
            'Stagevergoeding' => $vacancy->allowance ? "€ {$vacancy->allowance} per maand" : null,
            'Aantal plekken' => (string) $vacancy->places,
        ]);
        $parts[] = '<ul>'.collect($facts)->map(fn ($value, $label) => '<li><strong>'.e($label).':</strong> '.e($value).'</li>')->join('').'</ul>';

        return implode('', $parts);
    }

    private static function place(Address $address): array
    {
        return [
            '@type' => 'Place',
            'name' => $address->name,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => trim($address->address_line_1.' '.$address->address_line_2),
                'postalCode' => $address->zip_code,
                'addressLocality' => $address->city,
                'addressCountry' => 'NL',
            ]),
            'geo' => ['@type' => 'GeoCoordinates', 'latitude' => $address->latitude, 'longitude' => $address->longitude],
        ];
    }

    /**
     * Het bedrijf, met (als er reviews zijn) de gemiddelde beoordeling door stagiairs.
     */
    public static function organization(Company $company, ?float $average, int $count): array
    {
        $organization = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $company->name,
            'url' => $company->website ?: SeoUrls::company($company),
            'description' => $company->description,
            'address' => $company->addresses->map(fn (Address $address) => self::place($address)['address'])->values()->all(),
        ]);

        if (! $count) {
            return [$organization];
        }

        return [$organization, [
            '@context' => 'https://schema.org',
            '@type' => 'EmployerAggregateRating',
            'itemReviewed' => ['@type' => 'Organization', 'name' => $company->name, 'sameAs' => SeoUrls::company($company)],
            'ratingValue' => round($average, 1),
            'ratingCount' => $count,
            'bestRating' => 5,
            'worstRating' => 1,
        ]];
    }

    /** De website zelf, met de zoekfunctie van de kaart */
    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'developer-stage.nl',
            'url' => SeoUrls::base().'/',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => SeoUrls::base().'/?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }
}
