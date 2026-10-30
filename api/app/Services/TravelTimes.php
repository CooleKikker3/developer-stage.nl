<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reistijden van één vertrekpunt naar veel bestemmingen.
 *
 * - Fiets en auto: OpenRouteService (gratis sleutel via openrouteservice.org)
 * - Openbaar vervoer: Google Routes API (betaald, sleutel via Google Cloud)
 * - Geen sleutel of storing: een schatting op basis van de afstand hemelsbreed
 */
class TravelTimes
{
    public const MODES = ['transit', 'bicycle', 'car'];

    // Voor de schatting: omrijfactor (wegen lopen niet in een rechte lijn), snelheid en vaste extra tijd
    private const ESTIMATE = [
        'bicycle' => ['detour' => 1.3, 'kmh' => 15, 'extra' => 0],
        'car' => ['detour' => 1.3, 'kmh' => 50, 'extra' => 5],      // + parkeren
        'transit' => ['detour' => 1.4, 'kmh' => 30, 'extra' => 12], // + lopen en wachten
    ];

    /**
     * @param  array{0: float, 1: float}  $origin  [lengtegraad, breedtegraad]
     * @param  array<int, array{0: float, 1: float}>  $destinations  id => [lengtegraad, breedtegraad]
     * @return array{estimated: bool, minutes: array<int, int|null>}
     */
    public function calculate(array $origin, string $mode, array $destinations): array
    {
        if ($destinations === []) {
            return ['estimated' => false, 'minutes' => []];
        }

        // Cache per bestemming; vertrekpunt afgerond op ±100 meter
        $prefix = sprintf('travel:%s:%.3f,%.3f:', $mode, $origin[0], $origin[1]);
        $minutes = [];
        $missing = [];
        foreach ($destinations as $id => $destination) {
            $cached = Cache::get($prefix.$id);
            if ($cached !== null) {
                $minutes[$id] = $cached === 'none' ? null : $cached;
            } else {
                $missing[$id] = $destination;
            }
        }

        $estimated = false;
        if ($missing !== []) {
            $fresh = $this->fromProvider($origin, $mode, $missing);

            if ($fresh === null) {
                $fresh = $this->estimate($origin, $mode, $missing);
                $estimated = true;
            } else {
                // Alleen echte reistijden bewaren; OV-tijden veranderen met de dienstregeling
                foreach ($fresh as $id => $value) {
                    Cache::put($prefix.$id, $value ?? 'none', $mode === 'transit' ? now()->addDay() : now()->addWeek());
                }
            }

            $minutes += $fresh;
        }

        return ['estimated' => $estimated, 'minutes' => $minutes];
    }

    /**
     * @return array<int, int|null>|null null = geen sleutel of storing
     */
    private function fromProvider(array $origin, string $mode, array $destinations): ?array
    {
        try {
            return match ($mode) {
                'bicycle', 'car' => $this->openRouteService($origin, $mode, $destinations),
                'transit' => $this->googleRoutes($origin, $destinations),
            };
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private function openRouteService(array $origin, string $mode, array $destinations): ?array
    {
        $key = config('services.openrouteservice.key');
        if (! $key) {
            return null;
        }

        $ids = array_keys($destinations);
        $profile = $mode === 'bicycle' ? 'cycling-regular' : 'driving-car';

        $response = Http::timeout(20)
            ->withHeaders(['Authorization' => $key])
            ->post("https://api.openrouteservice.org/v2/matrix/{$profile}", [
                'locations' => [$origin, ...array_values($destinations)],
                'sources' => [0],
                'destinations' => range(1, count($ids)),
                'metrics' => ['duration'],
            ])
            ->throw();

        $seconds = $response->json('durations.0');

        return collect($ids)
            ->mapWithKeys(fn (int $id, int $index) => [$id => isset($seconds[$index]) ? (int) round($seconds[$index] / 60) : null])
            ->all();
    }

    private function googleRoutes(array $origin, array $destinations): ?array
    {
        $key = config('services.google_routes.key');
        if (! $key) {
            return null;
        }

        $point = fn (array $lngLat) => ['waypoint' => ['location' => ['latLng' => ['latitude' => $lngLat[1], 'longitude' => $lngLat[0]]]]];

        // Altijd dezelfde vergelijkbare reis: de eerstvolgende werkdag om 08:30
        $departure = Carbon::now('Europe/Amsterdam')->addDay()->setTime(8, 30);
        while ($departure->isWeekend()) {
            $departure->addDay();
        }

        $minutes = [];
        // Google staat bij OV maximaal 100 bestemmingen per verzoek toe
        foreach (array_chunk($destinations, 100, true) as $chunk) {
            $ids = array_keys($chunk);

            $response = Http::timeout(20)
                ->withHeaders([
                    'X-Goog-Api-Key' => $key,
                    'X-Goog-FieldMask' => 'destinationIndex,duration,condition',
                ])
                ->post('https://routes.googleapis.com/distanceMatrix/v2:computeRouteMatrix', [
                    'origins' => [$point($origin)],
                    'destinations' => array_map($point, array_values($chunk)),
                    'travelMode' => 'TRANSIT',
                    'departureTime' => $departure->toIso8601ZuluString(),
                ])
                ->throw();

            foreach ($ids as $id) {
                $minutes[$id] = null;
            }
            foreach ($response->json() as $element) {
                if (($element['condition'] ?? null) === 'ROUTE_EXISTS' && isset($element['duration'])) {
                    $minutes[$ids[$element['destinationIndex']]] = (int) round(((int) rtrim($element['duration'], 's')) / 60);
                }
            }
        }

        return $minutes;
    }

    /**
     * Hoe ver kom je (hemelsbreed, in km) in zoveel minuten? Omgekeerde van estimate(); voor de reistijd-kaart.
     */
    public static function reachKm(string $mode, int $minutes): float
    {
        $settings = self::ESTIMATE[$mode];

        return max(0, $minutes - $settings['extra']) / 60 * $settings['kmh'] / $settings['detour'];
    }

    /**
     * @return array<int, int>
     */
    private function estimate(array $origin, string $mode, array $destinations): array
    {
        $settings = self::ESTIMATE[$mode];

        return collect($destinations)
            ->map(function (array $destination) use ($origin, $settings) {
                $km = $this->distanceKm($origin, $destination) * $settings['detour'];

                return (int) round($km / $settings['kmh'] * 60 + $settings['extra']);
            })
            ->all();
    }

    // Afstand hemelsbreed (haversine-formule)
    private function distanceKm(array $from, array $to): float
    {
        [$lng1, $lat1, $lng2, $lat2] = array_map('deg2rad', [$from[0], $from[1], $to[0], $to[1]]);
        $a = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(($lng2 - $lng1) / 2) ** 2;

        return 6371 * 2 * asin(sqrt($a));
    }
}
