<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Adres of postcode omzetten naar coördinaten, via de Geocoding API van MapTiler.
 */
class Geocoder
{
    public function isConfigured(): bool
    {
        return filled(config('services.maptiler.key'));
    }

    /**
     * @return array{label: string, city: ?string, latitude: float, longitude: float}|null null = niet gevonden
     */
    public function search(string $query): ?array
    {
        if (! $this->isConfigured() || trim($query) === '') {
            return null;
        }

        try {
            $response = Http::timeout(10)->get('https://api.maptiler.com/geocoding/'.rawurlencode($query).'.json', [
                'key' => config('services.maptiler.key'),
                'country' => 'nl',
                'language' => 'nl',
                'limit' => 1,
            ]);
        } catch (Throwable) {
            return null;
        }

        $feature = $response->successful() ? $response->json('features.0') : null;
        if (! $feature || ! isset($feature['center'])) {
            return null;
        }

        [$longitude, $latitude] = $feature['center'];

        return [
            'label' => $feature['place_name'] ?? $query,
            // Plaats uit de context, bijv. "municipality.23879" => "Nijmegen"
            'city' => collect($feature['context'] ?? [])->first(fn (array $part) => str_starts_with($part['id'] ?? '', 'municipality.'))['text'] ?? null,
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
        ];
    }
}
