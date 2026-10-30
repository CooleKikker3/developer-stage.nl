<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Nederlands adres opzoeken op postcode + huisnummer, via de Locatieserver van PDOK
 * (de officiële adressen uit de BAG, gratis en zonder sleutel). Geeft de juiste
 * straatnaam, plaats en coördinaten terug, zodat een bedrijf die niet zelf hoeft op te zoeken.
 */
class AddressLookup
{
    private const URL = 'https://api.pdok.nl/bzk/locatieserver/search/v3_1/free';

    public function __construct(private Geocoder $geocoder) {}

    /**
     * @return array{address_line_1: string, zip_code: string, city: string, label: string, latitude: float, longitude: float}|null null = bestaat niet
     */
    public function find(?string $zipCode, ?string $addressLine): ?array
    {
        $zip = self::normalizeZip($zipCode);
        $number = self::houseNumber($addressLine);
        if (! $zip || ! $number) {
            return null;
        }

        $key = 'address-lookup:'.$zip.':'.mb_strtolower(implode('-', $number));

        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached ?: null;
        }

        $found = $this->fromPdok($zip, $number) ?? $this->fromGeocoder($zip, (string) $addressLine);
        // Gevonden adressen lang onthouden; "niet gevonden" kort (het formulier vraagt het bij elke toetsaanslag)
        Cache::put($key, $found ?? false, $found ? now()->addDays(30) : now()->addMinutes(10));

        return $found;
    }

    // "6511xp" / "6511 XP" => "6511XP"
    public static function normalizeZip(?string $zipCode): ?string
    {
        $zip = strtoupper(preg_replace('/\s+/', '', (string) $zipCode));

        return preg_match('/^[1-9]\d{3}[A-Z]{2}$/', $zip) ? $zip : null;
    }

    // "Waalkade 12a" => ['12', 'a', ''], "Laan 3-bis" => ['3', '', 'bis']
    public static function houseNumber(?string $addressLine): ?array
    {
        if (! preg_match('/(\d+)\s*([a-z])?\s*(?:[-\s]\s*([a-z0-9]{1,4}))?\s*$/i', trim((string) $addressLine), $match)) {
            return null;
        }

        return [$match[1], strtolower($match[2] ?? ''), strtolower($match[3] ?? '')];
    }

    private function fromPdok(string $zip, array $number): ?array
    {
        [$houseNumber, $letter, $addition] = $number;

        try {
            $response = Http::timeout(8)->get(self::URL, [
                'q' => "postcode:{$zip} and huisnummer:{$houseNumber}",
                'fq' => 'type:adres',
                'rows' => 20,
                'fl' => 'straatnaam,huisnummer,huisletter,huisnummertoevoeging,postcode,woonplaatsnaam,weergavenaam,centroide_ll',
            ]);
        } catch (Throwable) {
            return null;
        }

        $docs = collect($response->successful() ? $response->json('response.docs', []) : [])
            ->filter(fn (array $doc) => (string) ($doc['huisnummer'] ?? '') === $houseNumber);
        if ($docs->isEmpty()) {
            return null;
        }

        // Met letter/toevoeging: die precies zoeken. Anders het "kale" huisnummer (of het eerste)
        $doc = $docs->first(fn (array $doc) => strtolower($doc['huisletter'] ?? '') === $letter
            && strtolower($doc['huisnummertoevoeging'] ?? '') === $addition)
            ?? ($letter || $addition ? null : $docs->first());

        if (! $doc || ! preg_match('/POINT\(([\d.]+) ([\d.]+)\)/', $doc['centroide_ll'] ?? '', $point)) {
            return null;
        }

        $line = trim("{$doc['straatnaam']} {$doc['huisnummer']}".($doc['huisletter'] ?? '')
            .(isset($doc['huisnummertoevoeging']) ? "-{$doc['huisnummertoevoeging']}" : ''));
        $prettyZip = substr($zip, 0, 4).' '.substr($zip, 4);

        return [
            'address_line_1' => $line,
            'zip_code' => $prettyZip,
            'city' => $doc['woonplaatsnaam'],
            'label' => "{$line}, {$prettyZip} {$doc['woonplaatsnaam']}",
            'latitude' => round((float) $point[2], 6),
            'longitude' => round((float) $point[1], 6),
        ];
    }

    // Reserve als PDOK onbereikbaar is: MapTiler (minder precies, maar beter dan niets)
    private function fromGeocoder(string $zip, string $addressLine): ?array
    {
        $result = $this->geocoder->search("{$addressLine} {$zip}");
        if (! $result || ! $result['city']) {
            return null;
        }

        $prettyZip = substr($zip, 0, 4).' '.substr($zip, 4);

        return [
            'address_line_1' => trim($addressLine),
            'zip_code' => $prettyZip,
            'city' => $result['city'],
            'label' => trim($addressLine).", {$prettyZip} {$result['city']}",
            'latitude' => round($result['latitude'], 6),
            'longitude' => round($result['longitude'], 6),
        ];
    }
}
