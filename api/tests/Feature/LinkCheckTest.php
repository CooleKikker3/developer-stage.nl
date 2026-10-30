<?php

namespace Tests\Feature;

use App\Models\Vacancy;
use App\Services\LinkChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LinkCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_recognises_working_broken_and_blocked_links(): void
    {
        Http::fake([
            'werkt.example/*' => Http::response('ok'),
            'weg.example/*' => Http::response('niet gevonden', 404),
            'blokkeert.example/*' => Http::response('nee', 403),
            'onbereikbaar.example/*' => fn () => throw new ConnectionException('timeout'),
        ]);
        $checker = new LinkChecker;

        $this->assertSame('ok', $checker->check('https://werkt.example/stage')['status']);
        $this->assertSame(['status' => 'broken', 'detail' => 'HTTP 404'], $checker->check('https://weg.example/stage'));
        $this->assertSame('unknown', $checker->check('https://blokkeert.example/stage')['status']);
        $this->assertSame('broken', $checker->check('https://onbereikbaar.example/stage')['status']);
    }

    public function test_the_command_checks_active_vacancies_and_broken_links_go_first_in_the_queue(): void
    {
        Http::fake([
            'werkt.example/*' => Http::response('ok'),
            'weg.example/*' => Http::response('', 404),
        ]);
        $working = Vacancy::factory()->create(['title' => 'Werkt', 'url' => 'https://werkt.example/a']);
        $broken = Vacancy::factory()->verified()->create(['title' => 'Kapot', 'url' => 'https://weg.example/b']);
        $inactive = Vacancy::factory()->inactive()->create(['url' => 'https://weg.example/c']);

        $this->artisan('vacancies:check-links')->assertSuccessful();

        $this->assertSame('ok', $working->refresh()->link_status);
        $this->assertSame('broken', $broken->refresh()->link_status);
        $this->assertNull($inactive->refresh()->link_status); // inactieve worden overgeslagen

        // Kapotte link komt vóór de nooit gecontroleerde vacature
        $this->assertSame('Kapot', Vacancy::verificationQueue()->first()->title);
    }

    public function test_a_new_url_resets_the_quality_mark(): void
    {
        $vacancy = Vacancy::factory()->verified()->create(['url' => 'https://oud.example']);
        $vacancy->forceFill(['link_status' => 'ok'])->save();

        $vacancy->update(['url' => 'https://nieuw.example']);

        $this->assertNull($vacancy->verified_at);
        $this->assertNull($vacancy->link_status);

        // Andere wijzigingen laten het keurmerk staan
        $vacancy->markAsVerified($vacancy->company->users()->make());
        $vacancy->update(['title' => 'Nieuwe titel']);
        $this->assertNotNull($vacancy->refresh()->verified_at);
    }
}
