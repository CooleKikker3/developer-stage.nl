<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyLead;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Zoekt bedrijven die al in de database staan en lijken op wat je aan het invullen bent.
 * Kijkt naar website (ook de werken-bij-pagina), naam, KvK-nummer, adres, e-maildomein en telefoon.
 * Geeft een waarschuwing, geen blokkade: twee echte bedrijven kunnen op elkaar lijken.
 */
class DuplicateCompanyFinder
{
    // E-maildomeinen die niets over het bedrijf zeggen
    private const PUBLIC_MAIL = ['gmail.com', 'hotmail.com', 'outlook.com', 'live.nl', 'live.com', 'hotmail.nl', 'yahoo.com',
        'icloud.com', 'me.com', 'kpnmail.nl', 'ziggo.nl', 'planet.nl', 'xs4all.nl', 'home.nl', 'msn.com', 'protonmail.com', 'proton.me'];

    // Woorden die niets zeggen over welk bedrijf het is
    private const NOISE = ['bv', 'b v', 'nv', 'vof', 'holding', 'group', 'groep', 'nederland', 'netherlands', 'nl', 'the', 'de', 'het',
        'software', 'it', 'ict', 'digital', 'online', 'solutions', 'services'];

    /**
     * @param  array{name?: ?string, website?: ?string, careers_url?: ?string, email?: ?string, phone_1?: ?string, kvk_number?: ?string, addresses?: ?array}  $input
     * @return Collection<int, array{company: Company, reasons: array<string>}>
     */
    public function find(array $input, ?int $ignoreId = null): Collection
    {
        $hosts = collect([$input['website'] ?? null, $input['careers_url'] ?? null])
            ->map(fn ($url) => CompanyLead::hostOf(CompanyLead::normalizeUrl((string) $url) ?? ''))->filter()->unique();
        $name = self::normalizeName($input['name'] ?? null);
        $kvk = preg_replace('/\D/', '', (string) ($input['kvk_number'] ?? ''));
        $mailDomain = self::mailDomain($input['email'] ?? null);
        $phone = self::normalizePhone($input['phone_1'] ?? null);
        $addresses = collect($input['addresses'] ?? [])->map(fn ($address) => self::addressKey($address['zip_code'] ?? null, $address['address_line_1'] ?? null))->filter();

        if ($hosts->isEmpty() && ! $name && strlen($kvk) !== 8 && ! $mailDomain && ! $phone && $addresses->isEmpty()) {
            return collect();
        }

        return Company::query()
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->with('addresses:id,company_id,address_line_1,zip_code')
            ->get(['id', 'name', 'website', 'careers_url', 'email', 'phone_1', 'kvk_number'])
            ->map(function (Company $company) use ($hosts, $name, $kvk, $mailDomain, $phone, $addresses) {
                $reasons = [];

                $theirHosts = collect([$company->website, $company->careers_url])->map(fn ($url) => CompanyLead::hostOf($url))->filter();
                if ($hosts->intersect($theirHosts)->isNotEmpty()) {
                    $reasons[] = 'zelfde website';
                }
                if (strlen($kvk) === 8 && $kvk === preg_replace('/\D/', '', (string) $company->kvk_number)) {
                    $reasons[] = 'zelfde KvK-nummer';
                }
                if ($name && ($why = self::nameMatch($name, self::normalizeName($company->name)))) {
                    $reasons[] = $why;
                }
                if ($mailDomain && $mailDomain === self::mailDomain($company->email)) {
                    $reasons[] = 'zelfde e-maildomein';
                }
                if ($phone && $phone === self::normalizePhone($company->phone_1)) {
                    $reasons[] = 'zelfde telefoonnummer';
                }
                $theirAddresses = $company->addresses->map(fn ($address) => self::addressKey($address->zip_code, $address->address_line_1))->filter();
                if ($addresses->intersect($theirAddresses)->isNotEmpty()) {
                    $reasons[] = 'zelfde adres';
                }

                return ['company' => $company, 'reasons' => $reasons];
            })
            ->filter(fn (array $match) => $match['reasons'] !== [])
            ->sortByDesc(fn (array $match) => count($match['reasons']))
            ->values()
            ->take(5);
    }

    /** "2BeFresh B.V." => "2befresh", "De Voorhoede" => "voorhoede" */
    public static function normalizeName(?string $name): ?string
    {
        $name = Str::lower(Str::ascii((string) $name));
        $name = preg_replace('/[^a-z0-9]+/', ' ', str_replace(['b.v.', 'n.v.', 'v.o.f.'], ['bv', 'nv', 'vof'], $name));
        $words = array_filter(explode(' ', $name), fn ($word) => $word !== '' && ! in_array($word, self::NOISE));
        $name = implode('', $words);

        return strlen($name) >= 3 ? $name : null;
    }

    private static function nameMatch(string $mine, ?string $theirs): ?string
    {
        if (! $theirs) {
            return null;
        }
        if ($mine === $theirs) {
            return 'zelfde naam';
        }
        // "pixel" in "pixelstudio", maar niet "it" in "kitchen"
        if (min(strlen($mine), strlen($theirs)) >= 4 && (str_contains($mine, $theirs) || str_contains($theirs, $mine))) {
            return 'naam lijkt erop';
        }
        similar_text($mine, $theirs, $percent);
        if (min(strlen($mine), strlen($theirs)) >= 5 && ($percent >= 85 || levenshtein($mine, $theirs) <= 1)) {
            return 'naam lijkt erop';
        }

        return null;
    }

    private static function mailDomain(?string $email): ?string
    {
        $domain = Str::lower(Str::after((string) $email, '@'));

        return str_contains((string) $email, '@') && str_contains($domain, '.') && ! in_array($domain, self::PUBLIC_MAIL) ? $domain : null;
    }

    /** "+31 (0)30-123 45 67" en "030 1234567" => "301234567" (laatste 9 cijfers) */
    private static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', str_replace('(0)', '', (string) $phone));

        return strlen($digits) >= 9 ? substr($digits, -9) : null;
    }

    /** Postcode + huisnummer, zoals "3401MX-10" */
    private static function addressKey(?string $zip, ?string $line): ?string
    {
        $zip = AddressLookup::normalizeZip($zip);
        $number = AddressLookup::houseNumber($line);

        return $zip && $number ? $zip.'-'.implode('', $number) : null;
    }
}
