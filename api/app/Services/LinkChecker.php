<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Controleert automatisch of een vacature-link nog werkt.
 * Dit is een hulpmiddel voor het team: het keurmerk blijft handwerk.
 */
class LinkChecker
{
    public const OK = 'ok';

    public const BROKEN = 'broken';         // 404/410 of site niet bereikbaar

    public const REDIRECTED = 'redirected'; // stuurt door naar een andere pagina (vaak: vacature is weg)

    public const UNKNOWN = 'unknown';       // site blokkeert de controle of geeft een serverfout

    /**
     * @return array{status: string, detail: ?string}
     */
    public function check(string $url): array
    {
        try {
            $response = Http::timeout(15)
                ->withUserAgent('Mozilla/5.0 (compatible; developer-stage.nl linkcheck)')
                ->get($url);
        } catch (ConnectionException) {
            return ['status' => self::BROKEN, 'detail' => 'Site niet bereikbaar'];
        }

        $status = $response->status();

        if (in_array($status, [404, 410])) {
            return ['status' => self::BROKEN, 'detail' => "HTTP {$status}"];
        }

        if (in_array($status, [401, 403, 429])) {
            return ['status' => self::UNKNOWN, 'detail' => "HTTP {$status}: site blokkeert de controle"];
        }

        if ($response->failed()) {
            return ['status' => self::UNKNOWN, 'detail' => "HTTP {$status}"];
        }

        // Doorgestuurd naar een andere pagina? Bijvoorbeeld naar het vacatureoverzicht.
        $finalUrl = (string) ($response->effectiveUri() ?? $url);
        if ($this->normalize($finalUrl) !== $this->normalize($url)) {
            return ['status' => self::REDIRECTED, 'detail' => Str::limit($finalUrl, 250)];
        }

        return ['status' => self::OK, 'detail' => null];
    }

    // http/https, www., hoofdletters, een / op het eind en ?utm=... maken niet uit
    private function normalize(string $url): string
    {
        $parts = parse_url(strtolower($url));
        $host = preg_replace('/^www\./', '', $parts['host'] ?? '');

        return $host.rtrim($parts['path'] ?? '', '/');
    }
}
