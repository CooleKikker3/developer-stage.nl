<?php

namespace App\Services;

use Anthropic\Client;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Wat Anthropic ons echt rekent, via de Usage and Cost Analytics API (ook mislukte of afgebroken
 * aanroepen tellen mee). Daarvoor is een Admin API-sleutel nodig (ANTHROPIC_ADMIN_KEY).
 *
 * Anthropic zet de kosten van een dag pas in het rapport als die dag (UTC) voorbij is.
 */
class AnthropicCosts
{
    public function isConfigured(): bool
    {
        return filled(config('services.anthropic.admin_key'));
    }

    /**
     * Kosten in dollars tussen twee momenten, of null als het (nog) niet lukt.
     * 10 minuten bewaard: Anthropic werkt de cijfers niet vaker bij.
     */
    public function dollarsBetween(Carbon $from, Carbon $to): ?float
    {
        if (! $this->isConfigured()) {
            return null;
        }

        // Anthropic rondt af op het hele uur; zo blijft de cache-sleutel ook 10 minuten gelijk
        $from = $from->copy()->utc()->startOfHour();
        $to = $to->copy()->utc()->startOfHour()->addHour();
        $key = 'anthropic-costs:'.$from->timestamp.':'.$to->timestamp;

        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached;
        }

        $dollars = $this->fetch($from, $to);
        if ($dollars !== null) {
            Cache::put($key, $dollars, now()->addMinutes(10));
        }

        return $dollars;
    }

    private function fetch(Carbon $from, Carbon $to): ?float
    {
        try {
            $rows = (new Client(apiKey: config('services.anthropic.admin_key')))->beta->organization->analytics->cost->list(
                startingAt: $from->toDateTimeImmutable(),
                endingAt: $to->toDateTimeImmutable(),
            );

            // Zonder group_by en time buckets is het één rij met het totaal; voor de zekerheid alles optellen.
            // Bedragen zijn tekst in centen met zes decimalen: "4128.000000" = $41,28
            $cents = 0.0;
            foreach ($rows->pagingEachItem() as $row) {
                $cents += (float) $row->cost->amount;
            }

            return $cents / 100;
        } catch (Throwable $exception) {
            Log::warning('Kosten ophalen bij Anthropic mislukt: '.$exception->getMessage());

            return null;
        }
    }
}
