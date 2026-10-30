<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Services\Geocoder;
use App\Services\TravelArea;
use App\Services\TravelTimes;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TravelTimeController extends Controller
{
    /**
     * Adres of postcode → coördinaten, voor het vertrekpunt van de student.
     */
    public function geocode(Request $request, Geocoder $geocoder)
    {
        $data = $request->validate(['q' => ['required', 'string', 'max:200']]);

        if (! $geocoder->isConfigured()) {
            return response()->json(['message' => 'Adressen zoeken is nog niet ingesteld.'], 503);
        }

        $result = $geocoder->search($data['q']);

        return $result
            ? response()->json(['data' => $result])
            : response()->json(['message' => 'Dit adres hebben we niet kunnen vinden.'], 404);
    }

    /**
     * Reistijd vanaf het vertrekpunt naar alle vestigingen met een actieve vacature.
     */
    public function index(Request $request, TravelTimes $travelTimes)
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(TravelTimes::MODES)],
            // Ruim rond Nederland
            'latitude' => ['required', 'numeric', 'between:50,54'],
            'longitude' => ['required', 'numeric', 'between:2,8'],
        ]);

        $destinations = Address::query()
            ->whereHas('vacancies', fn ($query) => $query->active())
            ->get()
            ->mapWithKeys(fn (Address $address) => [$address->id => [$address->longitude, $address->latitude]])
            ->all();

        $result = $travelTimes->calculate([(float) $data['longitude'], (float) $data['latitude']], $data['mode'], $destinations);

        return response()->json([
            'mode' => $data['mode'],
            'estimated' => $result['estimated'], // true = schatting op basis van afstand
            'minutes' => (object) $result['minutes'], // vestiging-id => minuten (null = geen route)
        ]);
    }

    /**
     * Reistijd-kaart (Stagepas): gebieden die je binnen 15, 30 en 45 minuten bereikt.
     */
    public function area(Request $request, TravelArea $travelArea)
    {
        abort_unless($request->user()->hasPass(), 403, 'De reistijd-kaart hoort bij de Stagepas.');

        $data = $request->validate([
            'mode' => ['required', Rule::in(TravelTimes::MODES)],
            'latitude' => ['required', 'numeric', 'between:50,54'],
            'longitude' => ['required', 'numeric', 'between:2,8'],
        ]);

        $result = $travelArea->around([(float) $data['longitude'], (float) $data['latitude']], $data['mode']);

        return response()->json([
            'mode' => $data['mode'],
            'estimated' => $result['estimated'], // true = cirkels op basis van afstand
            'area' => $result['area'],
        ]);
    }
}
