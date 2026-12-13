<?php

namespace App\Http\Resources;

use App\Models\Vacancy;
use App\Support\ApplyFields;
use App\Support\SeoUrls;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Vacancy */
class VacancyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'page_url' => SeoUrls::vacancy($this->resource), // vindbare vacaturepagina (SEO)
            'description' => $this->description,
            'type' => $this->type->value,
            'url' => $this->url,
            // Direct solliciteren: welke onderdelen vraagt het bedrijf? (het e-mailadres blijft geheim)
            'direct_apply' => $this->acceptsDirectApplications(),
            'apply_fields' => $this->acceptsDirectApplications() ? ApplyFields::for($this->apply_fields) : [],
            // Keurmerk: laatste keer dat ons team handmatig controleerde of de vacature nog bestaat
            'verified_at' => $this->verified_at,
            'verification_level' => $this->verificationLevel(), // 'gold' (≤ 14 dagen), 'silver' (≤ 30 dagen) of null
            'is_verified' => $this->isVerified(),
            'places' => $this->places,
            'work_mode' => $this->work_mode->value,
            'allowance' => $this->allowance,
            'levels' => $this->levels->map->only(['name', 'slug', 'sort_order']), // opleidingsniveaus, in vaste volgorde
            'start_periods' => $this->start_periods ?? [],
            'apply_deadline' => $this->apply_deadline?->toDateString(), // solliciteren kan tot en met (of null)
            'tags' => $this->tags->map->only(['name', 'slug']),
            // Vestigingen waar je deze stage loopt (id's uit company.addresses)
            'address_ids' => $this->addresses->pluck('id'),
        ];
    }
}
