<?php

namespace App\Http\Resources;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Application */
class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'vacancy_id' => $this->vacancy_id,
            'status' => $this->status->value,
            'notes' => $this->notes,
            'updated_at' => $this->updated_at,
            // Meesturen, want inactieve vacatures staan niet meer in /api/companies
            // maar moeten wel in "Mijn stages" blijven staan.
            'vacancy' => [
                'title' => $this->vacancy->title,
                'is_active' => $this->vacancy->is_active,
            ],
            'company' => [
                'slug' => $this->vacancy->company->slug,
                'name' => $this->vacancy->company->name,
            ],
        ];
    }
}
