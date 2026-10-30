<?php

namespace Tests\Feature;

use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\RelationManagers\VacanciesRelationManager;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Address;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_can_open_the_company_pages(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $company = Company::factory()->create();

        $this->actingAs($admin)->get('/admin/companies')->assertOk()->assertSee($company->name);
        $this->actingAs($admin)->get('/admin/companies/create')->assertOk();
        $this->actingAs($admin)->get("/admin/companies/{$company->id}/edit")->assertOk();
        $this->actingAs($admin)->get('/admin/tags')->assertOk();
        $this->actingAs($admin)->get('/admin/education-levels')->assertOk()->assertSee('WO Master');
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/reviews')->assertOk();
        $this->actingAs($admin)->get('/admin/reports')->assertOk();
    }

    public function test_admins_can_make_another_user_admin(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $student = User::factory()->create();

        $this->actingAs($admin);
        Livewire::test(ManageUsers::class)
            ->callTableAction('edit', $student, data: ['is_admin' => true])
            ->assertHasNoTableActionErrors();

        $this->assertTrue($student->refresh()->is_admin);
    }

    public function test_admins_can_add_a_vacancy_to_one_of_the_company_locations(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $company = Company::factory()->create();
        $location = Address::factory()->for($company)->create();
        $otherCompanyLocation = Address::factory()->create();

        $this->actingAs($admin);
        Livewire::test(VacanciesRelationManager::class, [
            'ownerRecord' => $company,
            'pageClass' => EditCompany::class,
        ])
            ->callTableAction('create', data: [
                'title' => 'Afstuderen bij ons',
                'type' => 'graduation',
                'places' => 1,
                'work_mode' => 'remote',
                'addresses' => [$location->id],
            ])
            ->assertHasNoTableActionErrors();

        $vacancy = $company->vacancies()->sole();
        $this->assertSame('Afstuderen bij ons', $vacancy->title);
        $this->assertEquals([$location->id], $vacancy->addresses->pluck('id')->all());

        // Een vestiging van een ander bedrijf kun je niet kiezen
        Livewire::test(VacanciesRelationManager::class, [
            'ownerRecord' => $company,
            'pageClass' => EditCompany::class,
        ])
            ->callTableAction('create', data: [
                'title' => 'Fout',
                'type' => 'graduation',
                'places' => 1,
                'work_mode' => 'remote',
                'addresses' => [$otherCompanyLocation->id],
            ])
            ->assertHasTableActionErrors(['addresses.0']);
    }

    public function test_students_cannot_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/companies')->assertForbidden();
    }
}
