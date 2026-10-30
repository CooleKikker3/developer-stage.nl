<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Filament\Company\Pages\ClaimCompany;
use App\Filament\Company\Resources\Applications\Pages\ListApplications;
use App\Filament\Company\Resources\MyCompany\Pages\EditMyCompany;
use App\Filament\Company\Resources\MyCompany\RelationManagers\ContactPersonsRelationManager;
use App\Filament\Company\Resources\MyCompany\RelationManagers\ReviewsRelationManager;
use App\Filament\Resources\Companies\RelationManagers\VacanciesRelationManager;
use App\Filament\Resources\CompanyClaims\Pages\ManageCompanyClaims;
use App\Models\Address;
use App\Models\Company;
use App\Models\CompanyClaim;
use App\Models\DirectApplication;
use App\Models\Review;
use App\Models\User;
use App\Models\Vacancy;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyPortalTest extends TestCase
{
    use RefreshDatabase;

    private function companyUser(Company $company): User
    {
        $user = User::factory()->create();
        $user->forceFill(['company_id' => $company->id])->save();

        return $user;
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_companies_can_register_and_see_the_claim_page(): void
    {
        $this->get('/bedrijf/register')->assertOk();

        $this->actingAs(User::factory()->create())->get('/bedrijf/claimen')->assertOk();
    }

    public function test_a_claim_from_the_company_email_domain_is_approved_right_away(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('company'));
        $user = User::factory()->create(['email' => 'lisa@pixel.nl']);
        $company = Company::factory()->create(['name' => 'Pixel', 'website' => 'https://www.pixel.nl']);

        $this->actingAs($user);
        Livewire::test(ClaimCompany::class)
            ->fillForm(['company_id' => $company->id, 'job_title' => 'Eigenaar'])
            ->call('submit')
            ->assertHasNoFormErrors();

        $claim = CompanyClaim::sole();
        $this->assertTrue($claim->email_domain_matches);
        $this->assertSame(ClaimStatus::Approved, $claim->status);
        $this->assertNull($claim->handled_by); // automatisch
        $this->assertTrue($user->refresh()->company->is($company));
    }

    public function test_a_claim_from_another_domain_waits_for_an_admin(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('company'));
        $company = Company::factory()->create(['name' => 'Pixel', 'website' => 'https://pixel.nl']);

        // Gratis maildienst, ander domein, of een bedrijf zonder bekende website: altijd met de hand
        foreach (['lisa@gmail.com', 'lisa@pixel-fans.nl'] as $email) {
            $user = User::factory()->create(['email' => $email]);
            $this->actingAs($user);
            Livewire::test(ClaimCompany::class)
                ->fillForm(['company_id' => $company->id, 'job_title' => 'Eigenaar'])
                ->call('submit');

            $this->assertSame(ClaimStatus::Pending, $user->companyClaims()->sole()->status);
            $this->assertNull($user->refresh()->company_id);
        }
    }

    public function test_a_new_company_with_a_matching_website_is_created_and_approved(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('company'));
        $user = User::factory()->create(['email' => 'hr@nieuwbureau.nl']);

        $this->actingAs($user);
        Livewire::test(ClaimCompany::class)
            ->fillForm(['is_new' => true, 'company_name' => 'Nieuw Bureau', 'website' => 'https://nieuwbureau.nl', 'job_title' => 'HR'])
            ->call('submit')
            ->assertHasNoFormErrors();

        $company = $user->refresh()->company;
        $this->assertSame('Nieuw Bureau', $company->name);
        $this->assertSame('https://nieuwbureau.nl', $company->website);
        $this->assertTrue($company->isClaimed());
    }

    public function test_an_unverified_email_never_approves_automatically(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('company'));
        $user = User::factory()->unverified()->create(['email' => 'lisa@pixel.nl']);
        $company = Company::factory()->create(['website' => 'https://pixel.nl']);

        $this->actingAs($user);
        Livewire::test(ClaimCompany::class)
            ->fillForm(['company_id' => $company->id, 'job_title' => 'Eigenaar'])
            ->call('submit');

        $this->assertNull($user->refresh()->company_id);
    }

    public function test_an_admin_approves_a_claim_for_a_new_company(): void
    {
        $claim = CompanyClaim::factory()->create(['company_id' => null, 'company_name' => 'Nieuw Bureau']);

        $this->actingAs($this->admin());
        Livewire::test(ManageCompanyClaims::class)->callTableAction('approve', $claim);

        $claim->refresh();
        $this->assertSame(ClaimStatus::Approved, $claim->status);
        $this->assertSame('Nieuw Bureau', $claim->company->name);
        $this->assertTrue($claim->company->isClaimed());
        $this->assertTrue($claim->user->refresh()->company->is($claim->company));
    }

    public function test_a_company_account_only_sees_its_own_company(): void
    {
        $mine = Company::factory()->create();
        $other = Company::factory()->create();
        $user = $this->companyUser($mine);

        // Geen id in de URL: je krijgt altijd je eigen bedrijf
        $this->actingAs($user)->get('/bedrijf/mijn-bedrijf')->assertOk()->assertSee($mine->name)->assertDontSee($other->name);
        $this->actingAs($user)->get("/bedrijf/mijn-bedrijf/{$other->id}")->assertNotFound();
        $this->actingAs($user)->get('/bedrijf/claimen')->assertForbidden();
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_a_company_can_add_a_vacancy_to_its_own_location(): void
    {
        $company = Company::factory()->create();
        $location = Address::factory()->for($company)->create();
        Filament::setCurrentPanel(Filament::getPanel('company'));

        $this->actingAs($this->companyUser($company));
        Livewire::test(VacanciesRelationManager::class, ['ownerRecord' => $company, 'pageClass' => EditMyCompany::class])
            ->callTableAction('create', data: [
                'title' => 'Stage frontend',
                'type' => 'work_placement',
                'places' => 1,
                'work_mode' => 'hybrid',
                'addresses' => [$location->id],
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Stage frontend', $company->vacancies()->sole()->title);
    }

    public function test_a_company_can_respond_to_a_review_and_students_see_it(): void
    {
        $company = Company::factory()->create(['name' => 'Pixel']);
        $review = Review::factory()->for($company)->create();
        Filament::setCurrentPanel(Filament::getPanel('company'));

        $this->actingAs($this->companyUser($company));
        Livewire::test(ReviewsRelationManager::class, ['ownerRecord' => $company, 'pageClass' => EditMyCompany::class])
            ->assertDontSee($review->user->name) // anoniem, ook voor het bedrijf
            ->callTableAction('respond', $review, data: ['company_response' => 'Dank voor je feedback!'])
            ->assertHasNoTableActionErrors();

        // Studenten met een Stagepas lezen de reactie
        $student = User::factory()->create();
        $student->forceFill(['pass_purchased_at' => now()])->save();
        Sanctum::actingAs($student);
        $this->getJson('/api/companies/pixel/reviews')
            ->assertJsonPath('data.0.company_response', 'Dank voor je feedback!');
    }

    public function test_a_company_manages_contact_persons_in_their_own_tab(): void
    {
        $company = Company::factory()->create();
        Filament::setCurrentPanel(Filament::getPanel('company'));
        $this->actingAs($this->companyUser($company));

        // De tabbladen staan op de bewerkpagina; contactpersonen is ?relation=1
        $this->get('/bedrijf/mijn-bedrijf?relation=1')->assertOk()->assertSee('Contactpersonen');

        Livewire::test(ContactPersonsRelationManager::class, ['ownerRecord' => $company, 'pageClass' => EditMyCompany::class])
            ->callTableAction('create', data: ['name' => 'Sanne', 'job_title' => 'Stagebegeleider', 'email' => 'sanne@pixel.example'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Stagebegeleider', $company->contactPersons()->sole()->job_title);
    }

    public function test_a_company_only_sees_applications_for_its_own_vacancies(): void
    {
        $company = Company::factory()->create();
        $own = DirectApplication::factory()->for(Vacancy::factory()->for($company))->create();
        $other = DirectApplication::factory()->create();
        Filament::setCurrentPanel(Filament::getPanel('company'));
        $this->actingAs($this->companyUser($company));

        $this->get('/bedrijf/sollicitaties')->assertOk();

        Livewire::test(ListApplications::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_company_accounts_cannot_write_reviews(): void
    {
        $company = Company::factory()->create();
        Company::factory()->create(['name' => 'Concurrent']);
        Sanctum::actingAs($this->companyUser($company));

        $this->putJson('/api/companies/concurrent/review', [
            'rating' => 1, 'title' => 'Slecht', 'body' => 'Dit is een nepreview van een concurrent.',
        ])->assertForbidden();
    }
}
