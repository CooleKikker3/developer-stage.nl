<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Support\Seo\LandingCatalog;
use App\Support\SeoUrls;

/**
 * sitemap.xml, robots.txt en llms.txt: de wegwijzers voor zoekmachines en AI-crawlers.
 */
class SitemapController extends Controller
{
    public function sitemap(LandingCatalog $catalog)
    {
        $vacancies = $catalog->vacancies();
        $lastChange = $vacancies->max('updated_at') ?? now();

        $urls = collect([
            ['loc' => SeoUrls::base().'/', 'lastmod' => $lastChange, 'priority' => '1.0'],
            ['loc' => SeoUrls::landing(), 'lastmod' => $lastChange, 'priority' => '0.9'],
        ]);

        foreach ($catalog->pages() as $page) {
            $urls->push([
                'loc' => $page->url(),
                'lastmod' => $catalog->filter($page)->max('updated_at'),
                'priority' => $page->isCombined() ? '0.6' : '0.8',
            ]);
        }

        // Alleen bedrijven met een actieve vacature (de rest is dunne inhoud)
        $companies = Company::whereIn('id', $vacancies->pluck('company_id')->unique())->get();
        foreach ($companies as $company) {
            $urls->push(['loc' => SeoUrls::company($company), 'lastmod' => $company->updated_at, 'priority' => '0.7']);
        }

        foreach ($vacancies as $vacancy) {
            $urls->push(['loc' => SeoUrls::vacancy($vacancy), 'lastmod' => max($vacancy->updated_at, $vacancy->verified_at), 'priority' => '0.8']);
        }

        return response()->view('seo.sitemap', ['urls' => $urls], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        if (config('app.development_mode')) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $lines = [
            'User-agent: *',
            'Allow: /',
            // Beheer, bedrijfsportaal en API horen niet in zoekresultaten
            'Disallow: /admin',
            'Disallow: /bedrijf/',
            'Disallow: /bedrijf$',
            'Disallow: /api/',
            '',
            'Sitemap: '.SeoUrls::page('sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** llms.txt: korte samenvatting van de site voor AI-assistenten (llmstxt.org) */
    public function llms(LandingCatalog $catalog)
    {
        return response()
            ->view('seo.llms', ['catalog' => $catalog, 'pages' => $catalog->pages()], 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
