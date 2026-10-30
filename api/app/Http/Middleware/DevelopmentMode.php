<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ontwikkelmodus (DEVELOPMENT_MODE=true): de site is alleen bereikbaar vanaf DEVELOPMENT_ALLOWED_IPS.
 * Iedereen anders krijgt een "Coming Soon"-scherm met status 503 ("tijdelijk"), en niets wordt
 * geïndexeerd door zoekmachines of AI (noindex op alles, robots.txt verbiedt alles).
 */
class DevelopmentMode
{
    // Moet altijd werken: betalingen van Mollie, de gezondheidscheck, de voorvertoning en robots.txt (verbiedt dan alles)
    private const ALWAYS_OPEN = ['api/mollie/webhook', 'up', 'coming-soon', 'robots.txt'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.development_mode')) {
            return $next($request);
        }

        $response = $request->is(...self::ALWAYS_OPEN) || self::allowed($request)
            ? $next($request)
            : $this->comingSoon($request);

        // Ook voor jezelf: in ontwikkelmodus nooit indexeren
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    public static function allowed(Request $request): bool
    {
        return IpUtils::checkIp((string) $request->ip(), config('app.development_allowed_ips'));
    }

    private function comingSoon(Request $request): Response
    {
        // Voor de kaart en andere API-gebruikers: een kort antwoord, geen data
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => 'developer-stage.nl is binnenkort online.', 'coming_soon' => true], 503);
        }

        return response()->view('coming-soon', status: 503)->header('Retry-After', 86400);
    }
}
