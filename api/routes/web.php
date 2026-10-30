<?php

use App\Http\Controllers\Seo\SeoPageController;
use App\Http\Controllers\Seo\SitemapController;
use App\Support\SeoUrls;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

// De kaart. Live loopt / via Laravel (zodat de ontwikkelmodus ook hier werkt); lokaal draait de kaart op Vite
// (WEB_URL), dus dan sturen we door.
Route::get('/', fn (Request $request) => $request->getHost() === parse_url(SeoUrls::base(), PHP_URL_HOST) && File::exists(config('app.web_index'))
    ? response(File::get(config('app.web_index')))
    : redirect()->away(SeoUrls::base().'/'));

// Voorvertoning van het "Coming Soon"-scherm (altijd bereikbaar, ook in ontwikkelmodus)
Route::view('/coming-soon', 'coming-soon');

/*
| Vindbare URL's die allemaal de kaart openen, met de gegevens van die pagina erin voor zoekmachines
| (zie SpaShell). Live stuurt de webserver deze paden naar Laravel; lokaal regelt de Vite-proxy dat.
*/
Route::get('/stages', [SeoPageController::class, 'hub']);
Route::get('/stages/{first}/{second?}', [SeoPageController::class, 'landing'])
    ->where(['first' => '[a-z0-9-]+', 'second' => '[a-z0-9-]+']);
Route::get('/vacatures/{id}-{slug}', [SeoPageController::class, 'vacancy'])->where(['id' => '[0-9]+', 'slug' => '[a-z0-9-]*']);
Route::get('/vacatures/{id}', [SeoPageController::class, 'vacancy'])->where('id', '[0-9]+');
Route::get('/bedrijven/{slug}', [SeoPageController::class, 'company'])->where('slug', '[a-z0-9-]+');
// Oude uitlegpagina: het keurmerk staat nu in de zijbalk van de kaart
Route::permanentRedirect('/keurmerk', '/');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap']);
Route::get('/robots.txt', [SitemapController::class, 'robots']);
Route::get('/llms.txt', [SitemapController::class, 'llms']);
