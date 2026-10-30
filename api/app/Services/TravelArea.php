<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reistijd-kaart (Stagepas): waar kom je binnen 15, 30 en 45 minuten?
 *
 * - Fiets en auto: echte gebieden via OpenRouteService (isochronen), met OPENROUTESERVICE_KEY
 * - OV, of zonder sleutel: cirkels op basis van dezelfde schatting als TravelTimes
 */
class TravelArea
{
    public const BANDS = [15, 30, 45];

    private const PROFILES = ['bicycle' => 'cycling-regular', 'car' => 'driving-car'];

    /**
     * @param  array{0: float, 1: float}  $origin  [lengtegraad, breedtegraad]
     * @return array{estimated: bool, area: array} area = GeoJSON FeatureCollection, grootste band eerst
     */
    public function around(array $origin, string $mode): array
    {
        $key = sprintf('travel-area:%s:%.3f,%.3f', $mode, $origin[0], $origin[1]);

        return Cache::remember($key, now()->addDay(), function () use ($origin, $mode) {
            $area = $this->fromOpenRouteService($origin, $mode);

            return $area
                ? ['estimated' => false, 'area' => $area]
                : ['estimated' => true, 'area' => $this->circles($origin, $mode)];
        });
    }

    private function fromOpenRouteService(array $origin, string $mode): ?array
    {
        $key = config('services.openrouteservice.key');
        if (! $key || ! isset(self::PROFILES[$mode])) {
            return null;
        }

        try {
            $response = Http::withHeaders(['Authorization' => $key])
                ->timeout(15)
                ->post('https://api.openrouteservice.org/v2/isochrones/'.self::PROFILES[$mode], [
                    'locations' => [$origin],
                    'range' => array_map(fn (int $minutes) => $minutes * 60, self::BANDS),
                    'range_type' => 'time',
                ]);
        } catch (Throwable) {
            return null;
        }

        if ($response->failed() || ! $response->json('features')) {
            return null;
        }

        $features = collect($response->json('features'))
            ->map(fn (array $feature) => [
                'type' => 'Feature',
                'properties' => ['minutes' => (int) round($feature['properties']['value'] / 60)],
                'geometry' => $feature['geometry'],
            ])
            ->sortByDesc('properties.minutes')
            ->values()
            ->all();

        return ['type' => 'FeatureCollection', 'features' => $features];
    }

    private function circles(array $origin, string $mode): array
    {
        $features = collect(self::BANDS)
            ->sortDesc()
            ->map(fn (int $minutes) => [
                'type' => 'Feature',
                'properties' => ['minutes' => $minutes],
                'geometry' => ['type' => 'Polygon', 'coordinates' => [$this->circle($origin, TravelTimes::reachKm($mode, $minutes))]],
            ])
            ->values()
            ->all();

        return ['type' => 'FeatureCollection', 'features' => $features];
    }

    /** Cirkel van $km rond een punt, als 64 coördinaten (lengtegraad wordt breder richting de evenaar) */
    private function circle(array $origin, float $km): array
    {
        [$lng, $lat] = $origin;
        $points = [];
        for ($i = 0; $i <= 64; $i++) {
            $angle = 2 * M_PI * $i / 64;
            $points[] = [
                round($lng + ($km / (111.32 * cos(deg2rad($lat)))) * cos($angle), 5),
                round($lat + ($km / 110.57) * sin($angle), 5),
            ];
        }

        return $points;
    }
}
