<?php

namespace App\Http\Resources;

use App\Models\Address;
use App\Models\Company;
use App\Support\SeoUrls;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Company */
class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'page_url' => SeoUrls::company($this->resource), // vindbare bedrijfspagina (SEO)
            'name' => $this->name,
            'description' => $this->description,
            'company_type' => $this->company_type?->value, // software_company, it_department of null
            'recognized_training_company' => $this->recognized_training_company, // erkend leerbedrijf (SBB)
            'vacancies_last_year' => $this->vacancies_last_year,
            // Profiel wordt beheerd door het bedrijf zelf (geclaimd en goedgekeurd)
            'is_claimed' => $this->isClaimed(),
            // Gemiddelde en aantal zijn voor iedereen zichtbaar, de reviews zelf
            // haal je op via /api/companies/{slug}/reviews (daar komt later de paywall)
            'rating' => [
                'average' => $this->reviews_avg_rating ? round($this->reviews_avg_rating, 1) : null,
                'count' => $this->reviews_count,
            ],

            'general_contact' => [
                'phone_1' => $this->phone_1,
                'phone_2' => $this->phone_2,
                'email' => $this->email,
                'website' => $this->website,
                'linkedin' => $this->linkedin,
                'instagram' => $this->instagram,
                'facebook' => $this->facebook,
            ],
            'addresses' => $this->addresses->map(fn (Address $address) => [
                'id' => $address->id,
                'name' => $address->name,
                'address_line_1' => $address->address_line_1,
                'address_line_2' => $address->address_line_2,
                'zip_code' => $address->zip_code,
                'city' => $address->city,
                // [lengtegraad, breedtegraad], zoals GeoJSON het verwacht
                'coordinates' => [$address->longitude, $address->latitude],
            ]),
            'contact_persons' => $this->contactPersons->map->only(['name', 'job_title', 'phone', 'email']),
            'vacancies' => VacancyResource::collection($this->vacancies),
            // Niet meer beschikbaar: alleen titel, soort en jaar
            'past_vacancies' => $this->whenLoaded('pastVacancies', fn () => $this->pastVacancies->map(fn ($vacancy) => [
                'id' => $vacancy->id,
                'title' => $vacancy->title,
                'type' => $vacancy->type->value,
                'year' => $vacancy->created_at->year,
            ])),
        ];
    }
}
