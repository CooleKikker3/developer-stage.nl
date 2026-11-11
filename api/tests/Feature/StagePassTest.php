<?php

namespace Tests\Feature;

use App\Mail\VacancyAlertMail;
use App\Models\Address;
use App\Models\Company;
use App\Models\LetterCheck;
use App\Models\Tag;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StagePassTest extends TestCase
{
    use RefreshDatabase;

    private function student(bool $withPass = false): User
    {
        $user = User::factory()->create();
        if ($withPass) {
            $user->forceFill(['pass_purchased_at' => now()])->save();
        }
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_buying_the_pass_via_mollie(): void
    {
        config(['services.mollie.key' => 'test_abc']);
        Http::fake([
            'api.mollie.com/v2/payments' => Http::response(['id' => 'tr_123', 'status' => 'open', '_links' => ['checkout' => ['href' => 'https://www.mollie.com/checkout/tr_123']]], 201),
            'api.mollie.com/v2/payments/tr_123' => Http::sequence()
                ->push(['id' => 'tr_123', 'status' => 'open'])
                ->push(['id' => 'tr_123', 'status' => 'paid']),
        ]);
        $student = $this->student();

        $this->postJson('/api/pass/checkout', ['waive_withdrawal' => true])
            ->assertOk()
            ->assertJsonPath('data.checkout_url', 'https://www.mollie.com/checkout/tr_123');
        Http::assertSent(fn ($request) => $request->url() === 'https://api.mollie.com/v2/payments' && $request['amount'] === ['currency' => 'EUR', 'value' => '10.00']);

        // Nog niet betaald
        $this->postJson('/api/pass/sync')->assertJsonPath('data.has_pass', false);

        // Mollie meldt de betaling; wij vragen de status zelf op
        $this->post('/api/mollie/webhook', ['id' => 'tr_123'])->assertOk();
        $this->assertTrue($student->refresh()->hasPass());
        $this->getJson('/api/user')->assertJsonPath('has_pass', true);
    }

    public function test_a_fake_webhook_cannot_give_a_pass(): void
    {
        $this->post('/api/mollie/webhook', ['id' => 'tr_bestaat_niet'])->assertOk();
        $this->assertSame(0, User::whereNotNull('pass_purchased_at')->count());
    }

    public function test_without_a_mollie_key_you_get_a_demo_pass(): void
    {
        $student = $this->student();

        $this->postJson('/api/pass/checkout', ['waive_withdrawal' => true])->assertOk()->assertJsonPath('data.demo', true);
        $this->assertTrue($student->refresh()->hasPass());
        $this->postJson('/api/pass/checkout', ['waive_withdrawal' => true])->assertStatus(409); // al gekocht
    }

    public function test_without_selling_the_pass_its_features_are_free_except_the_letter_check(): void
    {
        config(['services.stagepas.enabled' => false]);
        $vacancy = Vacancy::factory()->create();
        $student = $this->student();

        $this->assertTrue($student->hasPass());
        $this->getJson('/api/site')->assertJsonPath('data.stagepas_enabled', false);
        $this->postJson('/api/pass/checkout', ['waive_withdrawal' => true])->assertNotFound();
        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => str_repeat('Motivatie. ', 20)])->assertNotFound();
    }

    public function test_the_letter_check_needs_a_pass_and_works_once_a_day(): void
    {
        $vacancy = Vacancy::factory()->create();
        $letter = str_repeat('Ik wil graag stage lopen bij jullie bedrijf omdat ik veel wil leren. ', 3);

        $this->student();
        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => $letter])->assertForbidden();

        $student = $this->student(withPass: true);
        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", [
            'letter' => $letter,
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])
            ->assertCreated()
            ->assertJsonStructure(['data' => ['feedback' => ['score', 'summary', 'strengths' => [['title', 'detail']], 'improvements', 'missing_for_vacancy', 'cv_tips']]])
            ->assertJsonPath('data.remaining_today', 0);

        // Alleen de feedback is bewaard, niet de brief
        $check = LetterCheck::sole();
        $this->assertTrue($check->with_letter && $check->with_cv);
        $this->assertStringNotContainsString('stage lopen bij jullie', $check->feedback);

        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => $letter])->assertStatus(429);
        $this->getJson("/api/vacancies/{$vacancy->id}/letter-check")->assertJsonPath('data.remaining_today', 0)->assertJsonPath('data.last.feedback.score', 6);

        // Morgen weer
        $this->travel(1)->days();
        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => $letter])->assertCreated();
        $this->assertSame(2, $student->letterChecks()->count());
    }

    public function test_the_daily_limit_can_be_turned_off_for_testing(): void
    {
        config(['services.anthropic.checks_per_day' => 0]);
        $vacancy = Vacancy::factory()->create();
        $letter = str_repeat('Ik wil graag stage lopen bij jullie bedrijf omdat ik veel wil leren. ', 3);
        $this->student(withPass: true);

        foreach (range(1, 3) as $attempt) {
            $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => $letter])
                ->assertCreated()
                ->assertJsonPath('data.remaining_today', null);
        }
    }

    public function test_a_pass_has_a_maximum_number_of_checks(): void
    {
        config(['services.anthropic.checks_per_day' => 0, 'services.anthropic.checks_per_pass' => 2]);
        $vacancy = Vacancy::factory()->create();
        $letter = str_repeat('Ik wil graag stage lopen bij jullie bedrijf omdat ik veel wil leren. ', 3);
        $this->student(withPass: true);

        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => $letter])->assertJsonPath('data.remaining_total', 1);
        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => $letter])->assertJsonPath('data.remaining_total', 0);
        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => $letter])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Je checks zijn op. Koop er 10 bij om verder te gaan.');

        // Ook morgen niet: het maximum geldt voor de hele pas
        $this->travel(1)->days();
        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => $letter])->assertStatus(429);
    }

    public function test_extra_checks_can_be_bought_when_they_run_out(): void
    {
        config(['services.anthropic.checks_per_day' => 0, 'services.anthropic.checks_per_pass' => 1]);
        $vacancy = Vacancy::factory()->create();
        $letter = str_repeat('Ik wil graag stage lopen bij jullie bedrijf omdat ik veel wil leren. ', 3);

        // Zonder pas geen bundel
        $this->student();
        $this->postJson('/api/pass/checkout', ['product' => 'checks', 'waive_withdrawal' => true])->assertForbidden();

        $student = $this->student(withPass: true);
        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => $letter])->assertCreated();
        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => $letter])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Je checks zijn op. Koop er 10 bij om verder te gaan.');

        // 10 checks voor € 5 (lokaal zonder Mollie: meteen betaald)
        $this->postJson('/api/pass/checkout', ['product' => 'checks', 'waive_withdrawal' => true])->assertOk()->assertJsonPath('data.extra_checks', 10);
        $this->assertSame(500, $student->payments()->where('product', 'checks')->sole()->amount_cents);

        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['letter' => $letter])
            ->assertCreated()
            ->assertJsonPath('data.remaining_total', 9);
    }

    public function test_a_paid_bundle_is_only_added_once(): void
    {
        $student = $this->student(withPass: true);
        $payment = $student->payments()->create(['product' => 'checks', 'checks' => 10, 'mollie_id' => 'tr_9', 'status' => 'open', 'amount_cents' => 500]);

        $payment->markAsPaid();
        $payment->markAsPaid(); // Mollie stuurt de webhook soms vaker

        $this->assertSame(10, $student->refresh()->extra_checks);
    }

    public function test_the_checks_overview_lists_earlier_feedback(): void
    {
        $vacancy = Vacancy::factory()->create(['title' => 'Backend stagiair']);
        $student = $this->student(withPass: true);
        $student->letterChecks()->create(['vacancy_id' => $vacancy->id, 'with_letter' => true, 'feedback' => json_encode(['score' => 7, 'summary' => 'Goed'])]);

        $this->getJson('/api/letter-checks')
            ->assertOk()
            ->assertJsonPath('data.0.vacancy.title', 'Backend stagiair')
            ->assertJsonPath('data.0.feedback.score', 7)
            ->assertJsonPath('remaining_total', 19)
            ->assertJsonPath('bundle.size', 10)
            ->assertJsonPath('bundle.price', '5.00');
    }

    public function test_the_letter_check_needs_a_letter_or_a_pdf(): void
    {
        $vacancy = Vacancy::factory()->create();
        $this->student(withPass: true);

        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", [])->assertJsonValidationErrors('letter');
        $this->postJson("/api/vacancies/{$vacancy->id}/letter-check", ['cv' => UploadedFile::fake()->create('cv.docx', 10)])
            ->assertJsonValidationErrors('cv');
    }

    public function test_the_travel_area_needs_a_pass_and_returns_bands(): void
    {
        $url = '/api/travel-area?mode=bicycle&latitude=52.09&longitude=5.12';

        $this->student();
        $this->getJson($url)->assertForbidden();

        $this->student(withPass: true);
        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('estimated', true) // geen openrouteservice-sleutel in tests
            ->assertJsonCount(3, 'area.features')
            ->assertJsonPath('area.features.0.properties.minutes', 45) // grootste eerst
            ->assertJsonPath('area.features.0.geometry.type', 'Polygon');
    }

    public function test_alerts_mail_new_matching_vacancies_once(): void
    {
        Mail::fake();
        $student = $this->student(withPass: true);
        $laravel = Tag::firstOrCreate(['name' => 'Laravel']);

        $this->postJson('/api/alerts', [
            'name' => 'Laravel in Utrecht',
            'query' => 'Utrecht',
            'filters' => ['tags' => [$laravel->slug], 'types' => [], 'levels' => [], 'periods' => [], 'workModes' => [], 'minAllowance' => 0, 'verification' => ''],
        ])->assertCreated()->assertJsonPath('data.summary', 'Laravel · "Utrecht"');

        $this->travel(1)->minutes();
        $company = Company::factory()->create();
        $utrecht = Address::factory()->for($company)->create(['city' => 'Utrecht']);
        $match = Vacancy::factory()->for($company)->create(['title' => 'Laravel stagiair']);
        $match->tags()->attach($laravel);
        $match->addresses()->attach($utrecht);
        Vacancy::factory()->for($company)->create(['title' => 'Zonder Laravel'])->addresses()->attach($utrecht);

        $this->artisan('alerts:send')->assertSuccessful();
        Mail::assertSent(VacancyAlertMail::class, fn (VacancyAlertMail $mail) => $mail->hasTo($student->email)
            && $mail->vacancies->pluck('title')->all() === ['Laravel stagiair']);

        // Volgende ochtend: niets nieuws, geen mail
        $this->artisan('alerts:send');
        Mail::assertSentCount(1);
    }

    public function test_alerts_need_a_pass_and_can_be_unsubscribed_from_the_mail(): void
    {
        $this->student();
        $this->postJson('/api/alerts', ['name' => 'Test', 'filters' => ['tags' => []]])->assertForbidden();

        $student = $this->student(withPass: true);
        $alert = $student->vacancyAlerts()->create(['name' => 'Test', 'filters' => []]);

        $this->get("/api/alerts/{$alert->id}/unsubscribe")->assertForbidden(); // zonder handtekening
        $this->get($alert->unsubscribeUrl())->assertRedirect();
        $this->assertSame(0, VacancyAlert::count());
    }
}
