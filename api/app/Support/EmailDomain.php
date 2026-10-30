<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Hoort een e-mailadres bij de website van een bedrijf? Zo controleren we bedrijfsclaims:
 * een werkend (bevestigd) adres op het domein van het bedrijf kan alleen iemand van dat bedrijf hebben.
 * Een KvK-nummer is openbaar en bewijst dus niets.
 */
class EmailDomain
{
    // Gratis maildiensten: daar kan iedereen een adres aanmaken, dus die tellen nooit als bedrijfsdomein
    private const FREE_MAIL = [
        'gmail.com', 'googlemail.com', 'outlook.com', 'outlook.nl', 'hotmail.com', 'hotmail.nl', 'live.com', 'live.nl',
        'msn.com', 'icloud.com', 'me.com', 'yahoo.com', 'yahoo.nl', 'protonmail.com', 'proton.me', 'gmx.com', 'gmx.net',
        'ziggo.nl', 'kpnmail.nl', 'kpnplanet.nl', 'planet.nl', 'hetnet.nl', 'home.nl', 'xs4all.nl', 'casema.nl', 'online.nl',
        'telfort.nl', 'tele2.nl', 'chello.nl', 'upcmail.nl', 'quicknet.nl', 'zeelandnet.nl', 'freedom.nl', 'solcon.nl',
    ];

    /** "Lisa@Grachtcode.NL" => "grachtcode.nl" */
    public static function ofEmail(string $email): string
    {
        return Str::lower(Str::afterLast(trim($email), '@'));
    }

    /** "https://www.grachtcode.nl/werken-bij" => "grachtcode.nl" (null bij geen geldige website) */
    public static function ofWebsite(?string $website): ?string
    {
        if (blank($website)) {
            return null;
        }

        $host = parse_url(Str::contains($website, '://') ? $website : 'https://'.$website, PHP_URL_HOST);

        return $host ? Str::lower(preg_replace('/^www\./i', '', $host)) : null;
    }

    public static function isFreeMail(string $domain): bool
    {
        return in_array($domain, self::FREE_MAIL, true);
    }

    /**
     * Zelfde domein, of het ene is een subdomein van het andere
     * (hr@mail.grachtcode.nl bij grachtcode.nl, of hr@grachtcode.nl bij werkenbij.grachtcode.nl).
     */
    public static function matches(string $email, ?string $website): bool
    {
        $mail = self::ofEmail($email);
        $site = self::ofWebsite($website);

        if (! $site || ! Str::contains($mail, '.') || self::isFreeMail($mail)) {
            return false;
        }

        return $mail === $site || Str::endsWith($mail, '.'.$site) || Str::endsWith($site, '.'.$mail);
    }
}
