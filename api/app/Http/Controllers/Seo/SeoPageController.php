<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Vacancy;
use App\Support\Seo\LandingCatalog;
use App\Support\Seo\SpaShell;
use App\Support\Seo\StructuredData;
use App\Support\SeoUrls;
use Illuminate\Support\Str;

/**
 * Vindbare URL's die allemaal de kaart openen: /bedrijven/pixel opent Pixel in de zijbalk,
 * /vacatures/16-... die vacature, /stages/utrecht/laravel de kaart met die filters.
 * De kaart is de enige interface; deze controller geeft hem alleen de juiste titel,
 * gestructureerde gegevens en tekst mee voor zoekmachines (zie SpaShell).
 */
class SeoPageController extends Controller
{
    /** /stages: alle plaatsen, technieken, niveaus en soorten (vooral voor zoekmachines) */
    public function hub(LandingCatalog $catalog)
    {
        $total = $catalog->vacancies()->count();
        $companies = $catalog->vacancies()->pluck('company_id')->unique()->count();

        return SpaShell::render([
            'title' => 'Stages software development per plaats, techniek en niveau',
            'description' => "{$total} actuele stagevacatures voor studenten Software Development bij {$companies} bedrijven, op één kaart. Zoek per plaats, techniek of opleidingsniveau.",
            'canonical' => SeoUrls::landing(),
        ], view('seo.shell.hub', ['pages' => $catalog->pages()])->render());
    }

    /** /stages/utrecht, /stages/laravel, /stages/utrecht/laravel */
    public function landing(LandingCatalog $catalog, string $first, ?string $second = null)
    {
        $filter = $catalog->resolve([$first, $second]);
        if (! $filter) {
            return $this->notFound();
        }

        $vacancies = $catalog->filter($filter);
        $count = $vacancies->count();
        $companies = $vacancies->pluck('company_id')->unique()->count();

        return SpaShell::render([
            'title' => $filter->heading()." ({$count} ".($count === 1 ? 'vacature' : 'vacatures').')',
            'description' => "{$count} actuele vacatures voor ".$filter->subject().$filter->place()
                ." bij {$companies} ".($companies === 1 ? 'bedrijf' : 'bedrijven').'. Met de hand gecontroleerd, met reistijd, op een interactieve kaart.',
            'canonical' => $filter->url(),
        ], view('seo.shell.landing', ['filter' => $filter, 'vacancies' => $vacancies])->render());
    }

    /** /vacatures/16-junior-webdeveloper */
    public function vacancy(int $id, ?string $slug = null)
    {
        $vacancy = Vacancy::with(['company.addresses', 'addresses', 'tags', 'levels'])->find($id);

        // Bestaat niet (meer) of is inactief: 410 Gone, zodat Google hem uit de resultaten haalt
        if (! $vacancy || ! $vacancy->is_active) {
            return $this->notFound('Deze vacature is niet meer beschikbaar', 410);
        }

        // Altijd één nette URL (verkeerde of oude slug => doorsturen)
        if ($slug !== Str::slug($vacancy->title)) {
            return redirect()->to(SeoUrls::vacancy($vacancy), 301);
        }

        $company = $vacancy->company;
        $locations = LandingCatalog::locationsOf($vacancy);
        $city = $locations->first()?->city;

        return SpaShell::render([
            'title' => "{$vacancy->title} bij {$company->name}".($city ? " in {$city}" : ''),
            'description' => Str::limit($vacancy->type->label()." bij {$company->name}".($city ? " in {$city}" : '').'. '
                .($vacancy->levels->isNotEmpty() ? $vacancy->levels->pluck('name')->join(', ').'. ' : '')
                .($vacancy->allowance ? "Stagevergoeding € {$vacancy->allowance} p/m. " : '')
                .($vacancy->description ?? ''), 158),
            'canonical' => SeoUrls::vacancy($vacancy),
            'json_ld' => [StructuredData::jobPosting($vacancy)],
        ], view('seo.shell.vacancy', ['vacancy' => $vacancy, 'locations' => $locations])->render());
    }

    /** /bedrijven/waalweb */
    public function company(string $slug)
    {
        $company = Company::where('slug', $slug)
            ->with(['addresses', 'vacancies' => fn ($query) => $query->active()->with('company')->orderBy('title')])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->first();

        if (! $company) {
            return $this->notFound();
        }

        $count = $company->vacancies->count();
        $cities = $company->addresses->pluck('city')->unique();

        return SpaShell::render([
            'title' => "Stage bij {$company->name}".($cities->isNotEmpty() ? ' in '.$cities->join(', ') : ''),
            'description' => Str::limit("Stage lopen bij {$company->name}? {$count} ".($count === 1 ? 'vacature' : 'vacatures')
                .($company->reviews_count ? ', beoordeeld met '.number_format($company->reviews_avg_rating, 1, ',', '').' van 5 door stagiairs' : '').'. '
                .($company->description ?? ''), 158),
            'canonical' => SeoUrls::company($company),
            // Zonder vacatures wel op de kaart, maar niet in Google
            'robots' => $count ? 'index, follow' : 'noindex, follow',
            'json_ld' => StructuredData::organization($company, $company->reviews_avg_rating, $company->reviews_count),
        ], view('seo.shell.company', ['company' => $company])->render());
    }

    /**
     * Bestaat niet (404) of niet meer (410): ook dan gewoon de kaart, geen foutpagina.
     * Zoekmachines krijgen de statuscode en noindex, zodat ze de URL vergeten.
     */
    private function notFound(string $title = 'Niet gevonden', int $status = 404)
    {
        return SpaShell::render([
            'title' => $title,
            'description' => 'Bekijk alle stages voor studenten Software Development op de kaart.',
            'canonical' => SeoUrls::base().'/',
            'robots' => 'noindex, follow',
        ], view('seo.shell.gone', ['title' => $title])->render(), $status);
    }
}
