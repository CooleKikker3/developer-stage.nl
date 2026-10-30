<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Company;
use App\Models\EducationLevel;
use App\Models\Review;
use App\Models\Tag;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SeoPagesTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Vacancy $vacancy;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.web_url' => 'https://developer-stage.nl']);

        // Een gebouwde kaart zoals web/dist/index.html, met de twee blokken die SpaShell vervangt
        $index = storage_path('framework/testing/index.html');
        File::ensureDirectoryExists(dirname($index));
        File::put($index, '<!DOCTYPE html><html><head><!-- seo:head --><title>Kaart</title><!-- /seo:head -->'
            .'<script type="module" src="/assets/kaart.js"></script></head>'
            .'<body><div id="app"><!-- seo:body --><p>Standaardtekst</p><!-- /seo:body --></div></body></html>');
        config(['app.web_index' => $index]);

        $this->company = Company::factory()->create(['name' => 'Pixel', 'website' => 'https://pixel.example']);
        $utrecht = Address::factory()->for($this->company)->create(['city' => 'Utrecht', 'address_line_1' => 'Oudegracht 1', 'zip_code' => '3511AA']);

        // Twee vacatures in Utrecht met Laravel, zodat de combinatiepagina bestaat
        foreach (['Laravel developer', 'Backend stagiair'] as $index => $title) {
            $vacancy = Vacancy::factory()->for($this->company)->create([
                'title' => $title, 'type' => 'work_placement', 'allowance' => 400 + $index * 100, 'work_mode' => 'hybrid',
            ]);
            $vacancy->addresses()->attach($utrecht);
            $vacancy->tags()->attach(Tag::firstOrCreate(['name' => 'Laravel']));
            $vacancy->levels()->attach(EducationLevel::where('slug', 'mbo-4')->value('id'));
            $vacancy->forceFill(['verified_at' => now()->subDays(3)])->save();
        }
        $this->vacancy = Vacancy::where('title', 'Laravel developer')->sole();
    }

    /** Alle JSON-LD-blokken van een pagina, als arrays */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

        return array_map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
    }

    private function ofType(array $blocks, string $type): ?array
    {
        return collect($blocks)->firstWhere('@type', $type);
    }

    public function test_a_vacancy_url_opens_the_map_with_a_valid_job_posting(): void
    {
        $html = $this->get('/vacatures/'.$this->vacancy->id.'-laravel-developer')
            ->assertOk()
            ->assertSee('<script type="module" src="/assets/kaart.js">', false) // de kaart zelf
            ->assertSee('<title>Laravel developer bij Pixel in Utrecht | developer-stage.nl</title>', false)
            ->assertSee('<h1>Laravel developer</h1>', false)
            ->assertDontSee('Standaardtekst')
            ->assertSee('<link rel="canonical" href="https://developer-stage.nl/vacatures/'.$this->vacancy->id.'-laravel-developer">', false)
            ->getContent();

        $job = $this->ofType($this->jsonLd($html), 'JobPosting');
        $this->assertSame('Laravel developer', $job['title']);
        $this->assertSame('INTERN', $job['employmentType']);
        $this->assertSame('Pixel', $job['hiringOrganization']['name']);
        $this->assertSame('Utrecht', $job['jobLocation'][0]['address']['addressLocality']);
        $this->assertSame('NL', $job['jobLocation'][0]['address']['addressCountry']);
        $this->assertSame(400, $job['baseSalary']['value']['value']);
        $this->assertArrayHasKey('validThrough', $job);
        $this->assertSame('MBO 4', $job['educationRequirements'][0]['credentialCategory']);
    }

    public function test_a_wrong_slug_redirects_and_an_inactive_vacancy_is_gone(): void
    {
        $this->get('/vacatures/'.$this->vacancy->id)->assertRedirect('https://developer-stage.nl/vacatures/'.$this->vacancy->id.'-laravel-developer');

        $this->vacancy->update(['is_active' => false]);
        $this->get('/vacatures/'.$this->vacancy->id.'-laravel-developer')
            ->assertStatus(410)
            ->assertSee('noindex', false)
            ->assertDontSee('JobPosting');
    }

    public function test_landing_pages_exist_only_with_vacancies(): void
    {
        $this->get('/stages/utrecht')->assertOk()->assertSee('Stages software development in Utrecht');
        $this->get('/stages/laravel')->assertOk()->assertSee('Laravel-stages');
        $this->get('/stages/mbo-4')->assertOk();
        $this->get('/stages/meewerkstage')->assertOk();
        $this->get('/stages/utrecht/laravel')->assertOk()->assertSee('Laravel-stages in Utrecht');

        // Bestaat niet, of geen vacatures
        $this->get('/stages/amsterdam')->assertNotFound();
        $this->get('/stages/afstudeerstage')->assertNotFound();
        $this->get('/stages/utrecht/wo-master')->assertNotFound();
    }

    public function test_a_combined_page_needs_at_least_two_vacancies(): void
    {
        $this->vacancy->update(['is_active' => false]);

        $this->get('/stages/utrecht')->assertOk();
        $this->get('/stages/utrecht/laravel')->assertNotFound();
    }

    public function test_a_landing_url_lists_its_vacancies_for_search_engines(): void
    {
        $this->get('/stages/utrecht/laravel')
            ->assertSee('<title>Laravel-stages in Utrecht (2 vacatures) | developer-stage.nl</title>', false)
            ->assertSee('href="https://developer-stage.nl/vacatures/'.$this->vacancy->id.'-laravel-developer"', false)
            ->assertSee('<link rel="canonical" href="https://developer-stage.nl/stages/utrecht/laravel">', false);
    }

    public function test_a_company_page_shows_the_rating_from_reviews(): void
    {
        Review::factory()->for($this->company)->create(['rating' => 4]);
        Review::factory()->for($this->company)->create(['rating' => 5]);

        $html = $this->get('/bedrijven/pixel')->assertOk()->assertSee('Stage bij Pixel in Utrecht | developer-stage.nl')->getContent();

        $rating = $this->ofType($this->jsonLd($html), 'EmployerAggregateRating');
        $this->assertEquals(4.5, $rating['ratingValue']);
        $this->assertSame(2, $rating['ratingCount']);
    }

    public function test_a_company_without_active_vacancies_is_not_indexed(): void
    {
        Vacancy::query()->update(['is_active' => false]);

        $this->get('/bedrijven/pixel')->assertOk()->assertSee('noindex, follow', false);
    }

    public function test_sitemap_robots_and_llms(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>https://developer-stage.nl/stages/utrecht/laravel</loc>', false)
            ->assertSee('<loc>https://developer-stage.nl/bedrijven/pixel</loc>', false)
            ->assertSee('<loc>https://developer-stage.nl/vacatures/'.$this->vacancy->id.'-laravel-developer</loc>', false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Sitemap: https://developer-stage.nl/sitemap.xml')
            ->assertSee('Disallow: /admin');

        $this->get('/llms.txt')->assertOk()->assertSee('# developer-stage.nl')->assertSee('Stages software development in Utrecht');
        $this->get('/keurmerk')->assertRedirect('/');
        $this->get('/stages')->assertOk()->assertSee('Stages software development in Utrecht');
    }

    public function test_unknown_urls_show_the_map_instead_of_an_error_page(): void
    {
        foreach (['/bedrijven/bestaat-niet' => 404, '/stages/amsterdam' => 404, '/vacatures/99999-weg' => 410] as $url => $status) {
            $this->get($url)
                ->assertStatus($status)
                ->assertSee('<script type="module" src="/assets/kaart.js">', false)
                ->assertSee('noindex, follow', false);
        }

        $this->get('/')->assertRedirect('https://developer-stage.nl/');
    }

    public function test_without_a_build_it_still_serves_the_page_content(): void
    {
        config(['app.web_index' => storage_path('framework/testing/bestaat-niet.html')]);

        $this->get('/bedrijven/pixel')->assertOk()->assertSee('<div id="app">', false)->assertSee('Stage bij Pixel');
    }

    public function test_the_api_gives_the_page_urls_to_the_map(): void
    {
        $this->getJson('/api/companies')
            ->assertJsonPath('data.0.page_url', 'https://developer-stage.nl/bedrijven/pixel')
            ->assertJsonPath('data.0.vacancies.0.page_url', 'https://developer-stage.nl/vacatures/'.Vacancy::where('title', 'Backend stagiair')->value('id').'-backend-stagiair');
    }
}
