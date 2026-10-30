<?php

namespace Tests\Feature;

use App\Filament\Company\Pages\AcceptInvitation;
use App\Filament\Company\Pages\Team;
use App\Models\Company;
use App\Models\CompanyInvitation;
use App\Models\User;
use App\Notifications\CompanyInvitationNotification;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyTeamTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('company'));
        $this->company = Company::factory()->create(['name' => 'Pixel']);
        $this->owner = User::factory()->create(['name' => 'Eigenaar']);
        $this->owner->forceFill(['company_id' => $this->company->id])->save();
    }

    /** Uitnodigen via de teampagina en de code uit de verstuurde e-mail halen */
    private function inviteAndGetCode(string $email): string
    {
        Notification::fake();
        $this->actingAs($this->owner);

        Livewire::test(Team::class)
            ->callAction('invite', data: ['email' => $email])
            ->assertHasNoActionErrors();

        $code = null;
        Notification::assertSentTo(new AnonymousNotifiable, CompanyInvitationNotification::class, function ($notification, $channels, $notifiable) use ($email, &$code) {
            $code = $notification->code;

            return $notifiable->routes['mail'] === $email;
        });

        return $code;
    }

    public function test_the_overview_and_team_pages_load_for_company_accounts(): void
    {
        $this->actingAs($this->owner)->get('/bedrijf/overzicht')->assertOk()->assertSee('Profiel compleet');
        $this->actingAs($this->owner)->get('/bedrijf/team')->assertOk()->assertSee('Eigenaar');

        // Zonder bedrijf: alleen de claimpagina
        $this->actingAs(User::factory()->create())->get('/bedrijf/overzicht')->assertForbidden();
    }

    public function test_a_colleague_can_be_invited_and_accept(): void
    {
        $code = $this->inviteAndGetCode('collega@pixel.example');

        // Alleen de hash staat in de database, niet de code uit de e-mail
        $this->assertDatabaseMissing('company_invitations', ['token' => $code]);

        $colleague = User::factory()->create(['email' => 'collega@pixel.example']);
        $this->actingAs($colleague);
        Livewire::test(AcceptInvitation::class, ['code' => $code])
            ->assertSee('Uitnodiging accepteren')
            ->call('accept');

        $this->assertTrue($colleague->refresh()->company->is($this->company));
        $this->assertNotNull(CompanyInvitation::sole()->accepted_at);
    }

    public function test_the_invitation_link_sends_guests_to_login_first(): void
    {
        $code = $this->inviteAndGetCode('collega@pixel.example');
        auth('company')->logout();
        auth()->logout();

        $this->get("/bedrijf/uitnodiging/{$code}")->assertRedirect('/bedrijf/login');
    }

    public function test_an_invitation_only_works_for_the_invited_email_address(): void
    {
        $code = $this->inviteAndGetCode('collega@pixel.example');

        $stranger = User::factory()->create(['email' => 'iemand.anders@example.com']);
        $this->actingAs($stranger);
        Livewire::test(AcceptInvitation::class, ['code' => $code])
            ->assertSee('ander e-mailadres')
            ->call('accept')
            ->assertForbidden();

        $this->assertNull($stranger->refresh()->company_id);
    }

    public function test_expired_and_unknown_invitations_do_not_work(): void
    {
        $code = $this->inviteAndGetCode('collega@pixel.example');
        CompanyInvitation::query()->update(['expires_at' => now()->subDay()]);

        $this->actingAs(User::factory()->create(['email' => 'collega@pixel.example']));
        Livewire::test(AcceptInvitation::class, ['code' => $code])->assertSee('verlopen');
        Livewire::test(AcceptInvitation::class, ['code' => 'onzin'])->assertSee('bestaat niet');
    }

    public function test_team_members_can_be_removed_but_not_yourself(): void
    {
        $colleague = User::factory()->create();
        $colleague->forceFill(['company_id' => $this->company->id])->save();

        $this->actingAs($this->owner);
        Livewire::test(Team::class)
            ->assertTableActionHidden('remove', $this->owner)
            ->callTableAction('remove', $colleague);

        $this->assertNull($colleague->refresh()->company_id);
        $this->assertNotNull($this->owner->refresh()->company_id);
    }

    public function test_you_cannot_remove_someone_from_another_company(): void
    {
        $outsider = User::factory()->create();
        $outsider->forceFill(['company_id' => Company::factory()->create()->id])->save();

        $this->actingAs($this->owner);
        Livewire::test(Team::class)->assertCanNotSeeTableRecords([$outsider]);
    }
}
