<?php

namespace Tests\Feature;

use App\Filament\Pages\CollectCompanies;
use App\Models\Company;
use App\Models\CompanyLead;
use App\Models\User;
use App\Services\WebsiteScraper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class CollectCompaniesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $html = fn (string $body, string $head = '') => Http::response("<html><head>{$head}</head><body>{$body}</body></html>", 200, ['Content-Type' => 'text/html; charset=utf-8']);

        Http::fake([
            'api.pdok.nl/*' => Http::response(['response' => ['docs' => [
                ['straatnaam' => 'Lorentzlaan', 'huisnummer' => 10, 'postcode' => '3401MX', 'woonplaatsnaam' => 'IJsselstein', 'centroide_ll' => 'POINT(5.06 52.01)'],
            ]]]),
            'api.maptiler.com/*' => Http::response(['features' => []]),
            'pixel.nl/contact' => $html('<h1>Contact</h1><p>Pixel BV<br>Lorentzlaan 10<br>3401 MX IJsselstein</p><p>KvK: 12345678</p>'),
            'pixel.nl/werken-bij*' => $html('<a href="/vacatures/stage-backend">Stage backend developer (Laravel)</a><a href="/vacatures/afstudeer">Afstudeeropdracht AI</a><a href="/vacatures/senior">Senior developer</a>'),
            'pixel.nl*' => $html(
                '<nav><a href="/contact">Contact</a><a href="/werken-bij?_gl=abc&team=dev">Werken bij</a></nav>
                 <p>Wij bouwen maatwerk software, webapplicaties en apps voor de zorg. SaaS en webdevelopment.</p>
                 <a href="mailto:hallo@pixel.nl">Mail ons</a> <a href="tel:+31301234567">Bel</a>
                 <a href="https://www.linkedin.com/company/pixel/">LinkedIn</a>',
                '<title>Home | Pixel - Software</title><meta name="description" content="Pixel bouwt software voor de zorg, al sinds 2010.">'
            ),
            'kapot.nl*' => Http::response('', 500),
        ]);
    }

    public function test_the_scraper_finds_company_details_on_the_website(): void
    {
        $data = app(WebsiteScraper::class)->scrape('https://pixel.nl');

        $this->assertSame('Pixel', $data['name']);
        $this->assertSame('Pixel bouwt software voor de zorg, al sinds 2010.', $data['description']);
        $this->assertSame('hallo@pixel.nl', $data['email']);
        $this->assertSame('+31301234567', $data['phone_1']);
        $this->assertSame('https://www.linkedin.com/company/pixel/', $data['linkedin']);
        $this->assertSame('12345678', $data['kvk_number']);
        $this->assertSame('https://pixel.nl/werken-bij?team=dev', $data['careers_url']);
        $this->assertSame('software_company', $data['company_type']);
        $this->assertSame([['address_line_1' => 'Lorentzlaan 10', 'zip_code' => '3401 MX', 'city' => 'IJsselstein']], $data['addresses']);
        $this->assertSame([
            ['title' => 'Stage backend developer (Laravel)', 'url' => 'https://pixel.nl/vacatures/stage-backend', 'type' => 'work_placement'],
            ['title' => 'Afstudeeropdracht AI', 'url' => 'https://pixel.nl/vacatures/afstudeer', 'type' => 'graduation'],
        ], $data['vacancies']);
    }

    public function test_submit_fetch_check_and_put_a_company_online(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get('/admin/collect-companies')->assertOk();

        $page = Livewire::test(CollectCompanies::class)
            ->set('urls.list', "pixel.nl\nhttps://www.kapot.nl/over\npixel.nl")
            ->call('submitUrls')
            ->assertHasNoErrors();
        $this->assertEqualsCanonicalizing(['pixel.nl', 'kapot.nl'], CompanyLead::pluck('host')->all());

        $this->artisan('leads:process')->assertSuccessful();
        $this->assertSame(CompanyLead::FAILED, CompanyLead::firstWhere('host', 'kapot.nl')->status);

        $page->call('refreshQueue')
            ->assertSet('data.name', 'Pixel')
            ->assertSet('data.company_type', 'software_company')
            ->set('data.recognized_training_company', true)
            ->set('data.contactPersons', ['c' => ['name' => 'Sanne de Vries', 'job_title' => 'Recruiter', 'email' => '', 'phone' => '']])
            ->call('approve')
            ->assertHasNoErrors()
            ->assertDispatched('company-online', name: 'Pixel', today: 1)
            ->assertSet('leadId', null);

        $company = Company::with('addresses', 'vacancies')->sole();
        $this->assertTrue($company->recognized_training_company);
        $this->assertSame('Hoofdvestiging', $company->addresses->sole()->name);
        $this->assertSame('IJsselstein', $company->addresses->sole()->city);
        $this->assertCount(2, $company->vacancies);
        $this->assertSame('Sanne de Vries', $company->contactPersons()->sole()->name);
        $this->assertSame(CompanyLead::APPROVED, CompanyLead::firstWhere('host', 'pixel.nl')->status);

        // Opnieuw insturen: staat er al
        $page->set('urls.list', 'www.pixel.nl')->call('submitUrls');
        $this->assertSame(2, CompanyLead::count());
    }
}
