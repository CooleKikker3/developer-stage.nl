<?php

namespace App\Services;

use App\Models\CompanyLead;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Haalt zoveel mogelijk bedrijfsgegevens van een website, zonder AI: alleen vaste regels.
 * Leest de homepage, de contactpagina en de werken-bij-pagina, en zoekt daarin naar
 * naam, beschrijving, contactgegevens, KvK-nummer, adressen (gecontroleerd via AddressLookup)
 * en links naar stagevacatures. Wat niet gevonden wordt, vult het beheer zelf aan.
 */
class WebsiteScraper
{
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';

    // Woorden die wijzen op een bedrijf dat zelf software maakt
    private const SOFTWARE_WORDS = ['software', 'webdevelopment', 'web development', 'webapplicatie', 'web applicatie', 'app ontwikkeling',
        'apps ', 'saas', 'maatwerk software', 'softwareontwikkeling', 'development', 'webshop', 'websites', 'digital agency', 'internetbureau', 'webbureau'];

    public function __construct(private AddressLookup $addresses) {}

    /**
     * @return array{name: ?string, description: ?string, email: ?string, phone_1: ?string, linkedin: ?string,
     *     instagram: ?string, facebook: ?string, kvk_number: ?string, website: string, careers_url: ?string,
     *     company_type: ?string, addresses: array, vacancies: array}
     */
    public function scrape(string $url): array
    {
        $home = $this->fetch($url);
        if (! $home) {
            throw new RuntimeException('Website niet bereikbaar');
        }

        $host = CompanyLead::hostOf($home['url']);
        $links = $this->links($home);
        $jsonLd = $this->jsonLd($home['xpath']);

        $contact = $this->fetchFirst($links, '/contact/i', $host);
        $careersUrl = $this->careersUrl($links);
        $careers = $careersUrl ? $this->fetch($careersUrl) : null;

        $pages = array_filter([$home, $contact, $careers]);
        $text = implode("\n", array_map(fn ($page) => $page['text'], $pages));
        $allLinks = array_merge($links, $contact ? $this->links($contact) : [], $careers ? $this->links($careers) : []);

        return [
            'name' => $this->name($home, $jsonLd, $host),
            'description' => $this->description($home['xpath']),
            'email' => $this->email($allLinks, $text, $host),
            'phone_1' => $this->phone($allLinks, $text),
            'linkedin' => $this->social($allLinks, '#linkedin\.com/company/#i'),
            'instagram' => $this->social($allLinks, '#instagram\.com/[^/?]+#i'),
            'facebook' => $this->social($allLinks, '#facebook\.com/[^/?]+#i'),
            'kvk_number' => preg_match('/k\.?v\.?k\.?[\s\-:.a-z]{0,12}?(\d{8})\b/i', $text, $m) ? $m[1] : null,
            'website' => CompanyLead::normalizeUrl($home['url']),
            'careers_url' => $careers ? $this->withoutTracking($careers['url']) : ($careersUrl ? $this->withoutTracking($careersUrl) : null),
            'company_type' => $this->guessType($text),
            'addresses' => $this->addresses($jsonLd, $text),
            'vacancies' => $this->vacancies($careers ? $this->links($careers) : $links),
        ];
    }

    /** @return array{url: string, xpath: DOMXPath, text: string}|null */
    private function fetch(string $url): ?array
    {
        try {
            $response = Http::timeout(12)->connectTimeout(6)
                ->withUserAgent(self::USER_AGENT)
                ->withHeaders(['Accept-Language' => 'nl-NL,nl;q=0.9,en;q=0.5'])
                ->get($url);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful() || ! str_contains((string) $response->header('Content-Type'), 'html')) {
            return null;
        }

        $html = substr($response->body(), 0, 3_000_000);
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();

        return ['url' => (string) ($response->effectiveUri() ?? $url), 'xpath' => new DOMXPath($dom), 'text' => $this->text($html)];
    }

    /** Eerste link (op dezelfde site) waarvan de tekst of het adres past bij $pattern, opgehaald */
    private function fetchFirst(array $links, string $pattern, ?string $host): ?array
    {
        foreach ($links as $link) {
            if (CompanyLead::hostOf($link['url']) === $host && (preg_match($pattern, $link['text']) || preg_match($pattern, parse_url($link['url'], PHP_URL_PATH) ?? ''))) {
                return $this->fetch($link['url']);
            }
        }

        return null;
    }

    /** Leesbare tekst, met een regel per blok (zodat straat en postcode niet aan elkaar plakken) */
    private function text(string $html): string
    {
        $html = preg_replace('#<(script|style|noscript|svg)\b.*?</\1>#is', ' ', $html);
        $html = preg_replace('#<br\s*/?>|</(p|div|li|h[1-6]|address|td|tr|span|a)>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);

        return collect(explode("\n", $text))->map(fn ($line) => trim(preg_replace('/[ \t]+/u', ' ', $line)))->filter()->join("\n");
    }

    /** @return array<array{url: string, text: string}> */
    private function links(array $page): array
    {
        $links = [];
        foreach ($page['xpath']->query('//a[@href]') as $a) {
            $href = trim($a->getAttribute('href'));
            $url = str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:') ? $href : $this->absolute($href, $page['url']);
            if ($url) {
                $links[] = ['url' => $url, 'text' => trim(preg_replace('/\s+/u', ' ', $a->textContent))];
            }
        }

        return $links;
    }

    private function absolute(string $href, string $base): ?string
    {
        if ($href === '' || str_starts_with($href, '#') || preg_match('#^(javascript|data):#i', $href)) {
            return null;
        }
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }

        $parts = parse_url($base);
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '');
        if (str_starts_with($href, '//')) {
            return ($parts['scheme'] ?? 'https').':'.$href;
        }
        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }

        return $origin.rtrim(preg_replace('#/[^/]*$#', '/', $parts['path'] ?? '/'), '/').'/'.$href;
    }

    /** Alle JSON-LD-blokken (schema.org) als één platte lijst */
    private function jsonLd(DOMXPath $xpath): array
    {
        $items = [];
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
            $data = json_decode($script->textContent, true);
            if (! is_array($data)) {
                continue;
            }
            $stack = [$data];
            while ($stack) {
                $item = array_pop($stack);
                if (! is_array($item)) {
                    continue;
                }
                if (isset($item['@type'])) {
                    $items[] = $item;
                }
                foreach ($item as $value) {
                    if (is_array($value)) {
                        $stack[] = $value;
                    }
                }
            }
        }

        return $items;
    }

    private function name(array $home, array $jsonLd, ?string $host): ?string
    {
        foreach ($jsonLd as $item) {
            $types = (array) $item['@type'];
            if (array_intersect($types, ['Organization', 'Corporation', 'LocalBusiness', 'ProfessionalService']) && is_string($item['name'] ?? null)) {
                return Str::limit(trim($item['name']), 100, '');
            }
        }

        $siteName = $home['xpath']->query('//meta[@property="og:site_name"]/@content')->item(0)?->nodeValue;
        if (filled($siteName)) {
            return Str::limit(trim($siteName), 100, '');
        }

        // "Home | 2BeFresh - Webdevelopment": het deel dat het meest op de domeinnaam lijkt
        $title = trim((string) $home['xpath']->query('//title')->item(0)?->textContent);
        $parts = array_values(array_filter(array_map('trim', preg_split('/\s+[|\-–—:·]\s+/u', $title))));
        if (! $parts) {
            return null;
        }
        $label = preg_replace('/[^a-z0-9]/', '', explode('.', (string) $host)[0]);
        usort($parts, function ($a, $b) use ($label) {
            similar_text($label, preg_replace('/[^a-z0-9]/', '', strtolower($a)), $pa);
            similar_text($label, preg_replace('/[^a-z0-9]/', '', strtolower($b)), $pb);

            return $pb <=> $pa;
        });

        return Str::limit($parts[0], 100, '');
    }

    private function description(DOMXPath $xpath): ?string
    {
        foreach (['//meta[@name="description"]/@content', '//meta[@property="og:description"]/@content'] as $query) {
            $value = trim((string) $xpath->query($query)->item(0)?->nodeValue);
            if (mb_strlen($value) >= 20) {
                return Str::limit(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 600);
            }
        }

        return null;
    }

    private function email(array $links, string $text, ?string $host): ?string
    {
        $found = [];
        foreach ($links as $link) {
            if (str_starts_with(strtolower($link['url']), 'mailto:')) {
                $found[] = strtolower(trim(explode('?', substr($link['url'], 7))[0]));
            }
        }
        preg_match_all('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', $text, $matches);
        $found = array_merge($found, array_map('strtolower', $matches[0]));

        $found = array_values(array_unique(array_filter($found, fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL)
            && ! preg_match('/\.(png|jpe?g|gif|svg|webp)$/', $email) && ! str_contains($email, 'example'))));
        if (! $found) {
            return null;
        }

        // Liefst een algemeen adres op het eigen domein
        usort($found, fn ($a, $b) => $this->emailScore($b, $host) <=> $this->emailScore($a, $host));

        return $found[0];
    }

    private function emailScore(string $email, ?string $host): int
    {
        [$local, $domain] = explode('@', $email);

        return ($host && str_ends_with($domain, $host) ? 2 : 0)
            + (preg_match('/^(info|hallo|hello|contact|mail|office|stage|jobs|werkenbij|hr|recruitment)$/', $local) ? 1 : 0);
    }

    private function phone(array $links, string $text): ?string
    {
        $number = $this->findPhone($links, $text);

        // "31201234567" => "+31201234567"
        return $number && preg_match('/^31\d{9}$/', $number) ? '+'.$number : $number;
    }

    private function findPhone(array $links, string $text): ?string
    {
        foreach ($links as $link) {
            if (str_starts_with(strtolower($link['url']), 'tel:')) {
                $number = trim(rawurldecode(substr($link['url'], 4)));
                if (strlen(preg_replace('/\D/', '', $number)) >= 10) {
                    return $number;
                }
            }
        }

        return preg_match('/(?<![\d])(?:\+31|0031|0)[\s\-()]*[1-9](?:[\s\-()]*\d){8}(?![\d])/', $text, $m) ? trim($m[0]) : null;
    }

    private function social(array $links, string $pattern): ?string
    {
        foreach ($links as $link) {
            if (preg_match($pattern, $link['url']) && ! preg_match('#/(share|sharer|intent)#i', $link['url'])) {
                return strtok($link['url'], '?');
            }
        }

        return null;
    }

    private function careersUrl(array $links): ?string
    {
        $best = null;
        $bestScore = 0;
        foreach ($links as $link) {
            $haystack = strtolower($link['text'].' '.$link['url']);
            $score = match (true) {
                (bool) preg_match('/werken[\s\-]?bij|werkenbij/', $haystack) => 3,
                (bool) preg_match('/vacatures|careers|vacancies/', $haystack) => 2,
                (bool) preg_match('/\b(jobs|career|vacature)\b/', $haystack) => 1,
                default => 0,
            };
            if ($score > $bestScore && ! str_starts_with($link['url'], 'mailto:') && ! preg_match('/linkedin|indeed|glassdoor/', $haystack)) {
                [$best, $bestScore] = [$link['url'], $score];
            }
        }

        return $best;
    }

    // ?_gl=..., ?utm_source=... en andere tracking weghalen
    private function withoutTracking(string $url): string
    {
        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $query);
        $query = array_filter($query, fn ($key) => ! preg_match('/^(_gl|_ga|utm_|gclid|fbclid|mc_|hs)/i', (string) $key), ARRAY_FILTER_USE_KEY);

        return strtok($url, '?').($query ? '?'.http_build_query($query) : '');
    }

    private function guessType(string $text): ?string
    {
        $text = mb_strtolower($text);
        $hits = collect(self::SOFTWARE_WORDS)->filter(fn ($word) => str_contains($text, $word))->count();

        return $hits >= 3 ? 'software_company' : null;
    }

    /**
     * Adressen uit JSON-LD en uit de tekst ("Lorentzlaan 10 / 3401 MX IJsselstein"),
     * alleen als ze echt bestaan volgens AddressLookup. Hooguit 5.
     */
    private function addresses(array $jsonLd, string $text): array
    {
        $candidates = [];
        foreach ($jsonLd as $item) {
            if (in_array('PostalAddress', (array) $item['@type']) && is_string($item['streetAddress'] ?? null) && is_string($item['postalCode'] ?? null)) {
                $candidates[] = [$item['streetAddress'], $item['postalCode']];
            }
        }

        // Straat + huisnummer, daarna (op dezelfde of de volgende regel) een postcode
        $pattern = '/(\p{Lu}[\p{L}\'.\-]+(?:\s[\p{L}\'.\-]+){0,4}\s\d{1,5}(?:\s?[a-zA-Z])?(?:\s?-\s?\d{1,4})?)\s*(?:,|\n|\s)\s*(\d{4}\s?[A-Z]{2})\b/u';
        preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $candidates[] = [$match[1], $match[2]];
        }

        $found = [];
        foreach (array_slice($candidates, 0, 10) as [$street, $zip]) {
            $address = $this->addresses->find($zip, $street);
            if ($address && ! isset($found[$address['zip_code'].$address['address_line_1']])) {
                $found[$address['zip_code'].$address['address_line_1']] = [
                    'address_line_1' => $address['address_line_1'],
                    'zip_code' => $address['zip_code'],
                    'city' => $address['city'],
                ];
            }
            if (count($found) >= 5) {
                break;
            }
        }

        return array_values($found);
    }

    /** Links naar stagevacatures (op de werken-bij-pagina, anders op de homepage). Hooguit 10. */
    private function vacancies(array $links): array
    {
        $found = [];
        foreach ($links as $link) {
            $title = $link['text'];
            if (mb_strlen($title) < 6 || mb_strlen($title) > 120 || str_starts_with($link['url'], 'mailto:')) {
                continue;
            }
            if (! preg_match('/\b(stage|stagiair|stagiaire|internship|intern|afstudeer\w*|graduation)\b/iu', $title)
                || preg_match('/^(stages?|vacatures?|alle vacatures|stage lopen)$/iu', $title)) {
                continue;
            }
            $found[$link['url']] = [
                'title' => $title,
                'url' => $this->withoutTracking($link['url']),
                'type' => preg_match('/afstudeer|graduat/i', $title) ? 'graduation' : 'work_placement',
            ];
            if (count($found) >= 10) {
                break;
            }
        }

        return array_values($found);
    }
}
