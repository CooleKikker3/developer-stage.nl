<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevelopmentModeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Company::factory()->create(['slug' => 'pixel']);
    }

    private function developmentMode(array $allowedIps): void
    {
        config(['app.development_mode' => true, 'app.development_allowed_ips' => $allowedIps]);
    }

    public function test_visitors_from_other_ips_see_coming_soon_everywhere(): void
    {
        $this->developmentMode(['86.81.8.181']); // tests komen van 127.0.0.1

        $this->get('/bedrijven/pixel')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '86400')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('op één kaart')
            ->assertDontSee('Pixel');

        $this->get('/admin/login')->assertStatus(503)->assertSee('op één kaart');
        $this->get('/bedrijf/login')->assertStatus(503);
        $this->get('/sitemap.xml')->assertStatus(503);
        $this->getJson('/api/companies')->assertStatus(503)->assertJsonPath('coming_soon', true)->assertJsonMissingPath('data');
    }

    public function test_robots_txt_forbids_everything_in_development_mode(): void
    {
        $this->developmentMode(['86.81.8.181']);

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /')->assertDontSee('Sitemap');
    }

    public function test_the_allowed_ip_sees_the_site_but_it_is_never_indexed(): void
    {
        $this->developmentMode(['127.0.0.1']);

        $this->getJson('/api/companies')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/bedrijven/pixel')->assertOk()->assertDontSee('op één kaart');
    }

    public function test_ip_ranges_are_allowed_too(): void
    {
        $this->developmentMode(['127.0.0.0/24']);

        $this->getJson('/api/companies')->assertOk();
    }

    public function test_mollie_and_the_preview_keep_working(): void
    {
        $this->developmentMode(['86.81.8.181']);

        $this->post('/api/mollie/webhook', ['id' => 'tr_onbekend'])->assertOk();
        $this->get('/coming-soon')->assertOk()->assertSee('op één kaart');
    }

    public function test_without_development_mode_nothing_changes(): void
    {
        $this->getJson('/api/companies')->assertOk()->assertHeaderMissing('X-Robots-Tag');
        $this->get('/robots.txt')->assertSee('Sitemap:');
    }
}
