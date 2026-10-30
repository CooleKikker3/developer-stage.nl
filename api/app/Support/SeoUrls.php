<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Vacancy;
use Illuminate\Support\Str;

/**
 * Alle publieke URL's op één plek. Ze beginnen altijd met het adres van de website (WEB_URL),
 * omdat de SEO-pagina's en de kaart op hetzelfde domein draaien.
 */
class SeoUrls
{
    public static function base(): string
    {
        return rtrim(config('app.web_url'), '/');
    }

    /** /vacatures/16-junior-webdeveloper */
    public static function vacancy(Vacancy $vacancy): string
    {
        return self::base().'/vacatures/'.$vacancy->id.'-'.Str::slug($vacancy->title);
    }

    /** /bedrijven/waalweb */
    public static function company(Company $company): string
    {
        return self::base().'/bedrijven/'.$company->slug;
    }

    /** /stages, /stages/utrecht, /stages/utrecht/laravel */
    public static function landing(string ...$segments): string
    {
        return self::base().'/stages'.collect($segments)->filter()->map(fn ($segment) => '/'.$segment)->join('');
    }

    public static function page(string $path): string
    {
        return self::base().'/'.ltrim($path, '/');
    }
}
