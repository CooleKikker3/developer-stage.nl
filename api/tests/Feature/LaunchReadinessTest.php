<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Mail\PurchaseConfirmation;
use App\Models\Company;
use App\Models\Review;
use App\Models\User;
use App\Support\EmailDomain;
use Filament\Facades\Filament;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Wat er voor de livegang bij kwam: e-mail bevestigen, herroepingsrecht, aankoopbevestiging,
 * pas geven/intrekken, account verwijderen en de e-maildomeincheck.
 */
class LaunchReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_sends_a_verification_mail_and_the_link_verifies(): void
    {
        Notification::fake();

        $this->postJson('/api/register', [
            'name' => 'Sanne', 'email' => 'sanne@example.com', 'password' => 'geheim1234', 'password_confirmation' => 'geheim1234',
        ])->assertCreated()->assertJsonPath('user.email_verified', false);

        $user = User::where('email', 'sanne@example.com')->sole();
        Notification::assertSentTo($user, VerifyEmail::class);

        $url = URL::temporarySignedRoute('verification.api', now()->addDay(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($url)->assertRedirect(config('app.web_url').'/?email=bevestigd');
        $this->assertTrue($user->refresh()->hasVerifiedEmail());

        // Zonder geldige handtekening werkt de link niet
        $this->get("/api/email/verify/{$user->id}/".sha1($user->email))->assertForbidden();
    }

    public function test_unverified_students_cannot_pay_mail_or_review_yet(): void
    {
        $user = User::factory()->unverified()->create();
        Sanctum::actingAs($user);
        $company = Company::factory()->create(['slug' => 'pixel']);

        $this->postJson('/api/pass/checkout', ['waive_withdrawal' => true])->assertForbidden()->assertJsonPath('unverified', true);
        $this->postJson('/api/alerts', ['name' => 'Test', 'filters' => []])->assertForbidden();
        $this->putJson('/api/companies/pixel/review', ['rating' => 4, 'title' => 'Top', 'body' => str_repeat('Leerzaam. ', 5)])->assertForbidden();

        // Opnieuw sturen kan wel
        Notification::fake();
        $this->postJson('/api/email/resend')->assertOk();
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_buying_needs_consent_for_direct_delivery_and_sends_a_receipt(): void
    {
        Mail::fake();
        $student = User::factory()->create();
        Sanctum::actingAs($student);

        $this->postJson('/api/pass/checkout')->assertJsonValidationErrors('waive_withdrawal');

        $this->postJson('/api/pass/checkout', ['waive_withdrawal' => true])->assertOk();
        $payment = $student->payments()->sole();
        $this->assertNotNull($payment->withdrawal_waived_at);
        Mail::assertSent(PurchaseConfirmation::class, fn (PurchaseConfirmation $mail) => $mail->hasTo($student->email)
            && $mail->product() === 'Stagepas');
    }

    public function test_the_receipt_shows_vat_and_seller_details(): void
    {
        config(['site.company_name' => 'Vink Software', 'site.kvk' => '12345678']);
        $student = User::factory()->create(['name' => 'Sanne de Boer']);
        $payment = $student->payments()->create(['product' => 'pass', 'mollie_id' => 'tr_1', 'status' => 'paid', 'amount_cents' => 1000, 'paid_at' => now(), 'withdrawal_waived_at' => now()]);

        (new PurchaseConfirmation($payment))
            ->assertSeeInHtml('Hoi Sanne')
            ->assertSeeInHtml('€ 8,26') // zonder btw
            ->assertSeeInHtml('€ 1,74') // btw
            ->assertSeeInHtml('€ 10,00')
            ->assertSeeInHtml('tr_1')
            ->assertSeeInHtml('KvK 12345678')
            ->assertSeeInHtml('herroepingsrecht');
    }

    public function test_admins_can_give_and_revoke_a_pass(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $student = User::factory()->create();
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(ManageUsers::class)->callTableAction('edit', $student, data: ['has_pass' => true])->assertHasNoTableActionErrors();
        $this->assertTrue($student->refresh()->hasPass());

        Livewire::test(ManageUsers::class)->callTableAction('edit', $student, data: ['has_pass' => false])->assertHasNoTableActionErrors();
        $this->assertFalse($student->refresh()->hasPass());
    }

    public function test_students_can_delete_their_account(): void
    {
        $student = User::factory()->create(['password' => 'geheim1234']);
        Review::factory()->for($student)->create();
        Sanctum::actingAs($student);

        $this->deleteJson('/api/account', ['password' => 'fout'])->assertJsonValidationErrors('password');
        $this->deleteJson('/api/account', ['password' => 'geheim1234'])->assertNoContent();

        $this->assertNull(User::find($student->id));
        $this->assertSame(0, Review::count());
    }

    public function test_the_last_company_account_leaving_frees_the_company(): void
    {
        $company = Company::factory()->create();
        $company->forceFill(['claimed_at' => now()])->save();
        $user = User::factory()->create(['password' => 'geheim1234']);
        $user->forceFill(['company_id' => $company->id])->save();
        Sanctum::actingAs($user);

        $this->deleteJson('/api/account', ['password' => 'geheim1234'])->assertNoContent();
        $this->assertFalse($company->refresh()->isClaimed());
    }

    public function test_admins_cannot_delete_themselves_from_the_map(): void
    {
        $admin = User::factory()->create(['password' => 'geheim1234']);
        $admin->forceFill(['is_admin' => true])->save();
        Sanctum::actingAs($admin);

        $this->deleteJson('/api/account', ['password' => 'geheim1234'])->assertForbidden();
    }

    public function test_email_domains_match_the_company_website(): void
    {
        $this->assertTrue(EmailDomain::matches('lisa@pixel.nl', 'https://www.pixel.nl/werken-bij'));
        $this->assertTrue(EmailDomain::matches('lisa@mail.pixel.nl', 'pixel.nl'));
        $this->assertTrue(EmailDomain::matches('lisa@pixel.nl', 'https://werkenbij.pixel.nl'));
        $this->assertFalse(EmailDomain::matches('lisa@gmail.com', 'https://gmail.com'));
        $this->assertFalse(EmailDomain::matches('lisa@superpixel.nl', 'https://pixel.nl'));
        $this->assertFalse(EmailDomain::matches('lisa@pixel.nl', null));
    }

    public function test_the_admin_and_company_logins_are_separate(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        // Alleen ingelogd in het beheer: het bedrijfsportaal vraagt gewoon om in te loggen
        $this->actingAs($admin, 'web');
        $this->get('/admin')->assertOk();
        $this->get('/bedrijf/claimen')->assertRedirect('/bedrijf/login');
        $this->get('/bedrijf/login')->assertOk();
    }

    public function test_logging_out_of_the_portal_keeps_the_admin_logged_in(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin); // in tests: ingelogd bij beide panelen

        $this->post('/bedrijf/logout')->assertRedirect();

        $this->assertFalse(auth('company')->check());
        $this->assertTrue(auth('web')->check());
    }

    public function test_error_pages_have_the_site_style(): void
    {
        $this->get('/bestaat-echt-niet')->assertNotFound()->assertSee('Deze pagina bestaat niet')->assertSee('Terug naar de kaart');
    }

    public function test_the_site_details_are_available_for_the_legal_windows(): void
    {
        config(['site.company_name' => 'Vink Software', 'site.email' => 'hallo@developer-stage.nl']);

        $this->getJson('/api/site')
            ->assertOk()
            ->assertJsonPath('data.company_name', 'Vink Software')
            ->assertJsonPath('data.email', 'hallo@developer-stage.nl')
            ->assertJsonPath('data.bundle.size', 10);
    }
}
