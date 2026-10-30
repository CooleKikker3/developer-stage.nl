<?php

namespace Tests\Feature;

use App\Filament\Resources\Payments\Pages\ManagePayments;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Vacancies\Pages\ManageVacancies;
use App\Filament\Resources\Vacancies\VacancyResource;
use App\Filament\Widgets\SiteStats;
use App\Filament\Widgets\StagePassFinance;
use App\Filament\Widgets\TodoOverview;
use App\Models\Address;
use App\Models\Company;
use App\Models\Report;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\AnthropicCosts;
use Filament\Facades\Filament;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_the_dashboard_shows_what_needs_to_be_done(): void
    {
        $vacancy = Vacancy::factory()->create(['title' => 'Kapotte vacature']);
        $vacancy->forceFill(['link_status' => 'broken'])->save();
        Report::factory()->for($vacancy, 'reportable')->create();
        Address::factory()->create(['zip_code' => 'BlaBla']);

        $this->get('/admin')
            ->assertOk()
            ->assertSeeLivewire(TodoOverview::class)
            ->assertSeeLivewire(SiteStats::class)
            ->assertDontSeeLivewire(FilamentInfoWidget::class);

        Livewire::test(TodoOverview::class)
            ->assertSee('Open meldingen')
            ->assertSee('Kapotte links')
            ->assertSee('Adressen die niet kloppen');
        Livewire::test(SiteStats::class)->assertSee('Actieve vacatures')->assertSee('Met keurmerk');
    }

    public function test_the_dashboard_compares_pass_revenue_with_ai_costs(): void
    {
        $student = User::factory()->create();
        $student->payments()->create(['mollie_id' => 'tr_1', 'status' => 'paid', 'amount_cents' => 1210, 'paid_at' => now()]);
        $student->payments()->create(['status' => 'paid', 'amount_cents' => 1000, 'paid_at' => now()]); // demo: telt niet
        $student->letterChecks()->create(['feedback' => '{}']);

        // Zonder Admin-sleutel: geen kosten, wel de opbrengst (€ 12,10 incl. btw = € 10,00 zonder)
        Livewire::test(StagePassFinance::class)
            ->assertSee('€ 12,10')
            ->assertSee('Vul ANTHROPIC_ADMIN_KEY in om dit te zien');

        // Met Admin-sleutel: de kosten van Anthropic
        $this->mock(AnthropicCosts::class, fn ($mock) => $mock->shouldReceive('dollarsBetween')->andReturn(0.50));
        Livewire::test(StagePassFinance::class)
            ->assertSee('$ 0,50')
            ->assertSee('Volgens Anthropic, t/m gisteren');
    }

    public function test_admins_can_give_a_user_extra_checks(): void
    {
        $student = User::factory()->create();
        $student->forceFill(['pass_purchased_at' => now()])->save();

        Livewire::test(ManageUsers::class)
            ->assertTableColumnStateSet('checks_left', 20, $student)
            ->callTableAction('edit', $student, data: ['extra_checks' => 5])
            ->assertHasNoTableActionErrors();

        $this->assertSame(5, $student->refresh()->extra_checks);
        $this->assertSame(25, $student->checksLeft());
    }

    public function test_transactions_are_listed_and_can_be_filtered_per_user(): void
    {
        $anna = User::factory()->create(['name' => 'Anna']);
        $bram = User::factory()->create(['name' => 'Bram']);
        $pass = $anna->payments()->create(['product' => 'pass', 'mollie_id' => 'tr_a', 'status' => 'paid', 'amount_cents' => 1000, 'paid_at' => now()]);
        $bundle = $anna->payments()->create(['product' => 'checks', 'checks' => 10, 'mollie_id' => 'tr_b', 'status' => 'open', 'amount_cents' => 500]);
        $other = $bram->payments()->create(['product' => 'pass', 'mollie_id' => 'tr_c', 'status' => 'paid', 'amount_cents' => 1000, 'paid_at' => now()]);

        $this->get('/admin/payments')->assertOk()->assertSee('Transacties');

        Livewire::test(ManagePayments::class)
            ->assertCanSeeTableRecords([$pass, $bundle, $other])
            ->assertSee('10 extra checks')
            ->filterTable('user', $anna->id)
            ->assertCanSeeTableRecords([$pass, $bundle])
            ->assertCanNotSeeTableRecords([$other]);

        // De knop bij een gebruiker opent dezelfde lijst, gefilterd op die gebruiker
        Livewire::test(ManageUsers::class)
            ->assertTableActionHasUrl('payments', PaymentResource::getUrl(parameters: ['filters' => ['user' => ['value' => $anna->id]]]), $anna);
    }

    public function test_all_vacancies_are_in_one_list_with_filters(): void
    {
        $gold = Vacancy::factory()->create(['title' => 'Goud gecontroleerd']);
        $gold->forceFill(['verified_at' => now()->subDays(2)])->save();
        $never = Vacancy::factory()->create(['title' => 'Nooit gecontroleerd']);
        $inactive = Vacancy::factory()->inactive()->create(['title' => 'Oud']);

        Livewire::test(ManageVacancies::class)
            ->assertCanSeeTableRecords([$gold, $never])
            ->assertCanNotSeeTableRecords([$inactive]) // standaard alleen actieve
            ->filterTable('keurmerk', 'none')
            ->assertCanSeeTableRecords([$never])
            ->assertCanNotSeeTableRecords([$gold]);
    }

    public function test_admins_can_add_a_vacancy_for_any_company(): void
    {
        $company = Company::factory()->create();
        $location = Address::factory()->for($company)->create();
        $otherLocation = Address::factory()->create();

        Livewire::test(ManageVacancies::class)
            ->callAction('create', data: [
                'company_id' => $company->id,
                'title' => 'Stage backend',
                'type' => 'work_placement',
                'places' => 1,
                'work_mode' => 'hybrid',
                'addresses' => [$otherLocation->id],
            ])
            ->assertHasActionErrors(['addresses']);

        Livewire::test(ManageVacancies::class)
            ->callAction('create', data: [
                'company_id' => $company->id,
                'title' => 'Stage backend',
                'type' => 'work_placement',
                'places' => 1,
                'work_mode' => 'hybrid',
                'addresses' => [$location->id],
            ])
            ->assertHasNoActionErrors();

        $vacancy = $company->vacancies()->sole();
        $this->assertSame('Stage backend', $vacancy->title);
        $this->assertEquals([$location->id], $vacancy->addresses->pluck('id')->all());
    }

    public function test_a_vacancy_can_be_verified_from_the_list(): void
    {
        $vacancy = Vacancy::factory()->create();

        Livewire::test(ManageVacancies::class)->callTableAction('verified', $vacancy);

        $this->assertSame('gold', $vacancy->refresh()->verificationLevel());
    }

    public function test_global_search_finds_vacancies_and_users(): void
    {
        Vacancy::factory()->create(['title' => 'Zoekbare Rust-stage']);
        User::factory()->create(['name' => 'Fenna Zoekers', 'email' => 'fenna@example.com']);

        $this->assertSame(1, VacancyResource::getGlobalSearchResults('Rust')->count());
        $this->assertSame(1, UserResource::getGlobalSearchResults('fenna@')->count());
    }
}
