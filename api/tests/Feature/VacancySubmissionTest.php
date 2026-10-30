<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Filament\Resources\VacancySubmissions\Pages\ManageVacancySubmissions;
use App\Models\Address;
use App\Models\Company;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancySubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class VacancySubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_guests_cannot_submit_a_vacancy(): void
    {
        $this->postJson('/api/vacancy-submissions', [])->assertUnauthorized();
    }

    public function test_a_user_can_submit_a_vacancy_with_a_link(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/vacancy-submissions', [
            'company_name' => 'Pixel',
            'title' => 'Stagiair frontend',
            'city' => 'Utrecht',
            'type' => 'work_placement',
            'url' => 'https://pixel.example/stage',
        ])->assertCreated();

        $submission = VacancySubmission::sole();
        $this->assertTrue($submission->user->is($user));
        $this->assertSame(ClaimStatus::Pending, $submission->status);
    }

    public function test_a_user_can_upload_the_vacancy_instead_of_a_link(): void
    {
        Storage::fake('local');
        Sanctum::actingAs(User::factory()->create());

        $this->post('/api/vacancy-submissions', [
            'company_name' => 'Pixel',
            'title' => 'Stagiair frontend',
            'city' => 'Utrecht',
            'file' => UploadedFile::fake()->create('vacature.pdf', 200, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $submission = VacancySubmission::sole();
        $this->assertSame('vacature.pdf', $submission->file_name);
        Storage::disk('local')->assertExists($submission->file_path);
    }

    public function test_a_link_or_a_file_is_required_and_only_safe_files_are_accepted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $base = ['company_name' => 'Pixel', 'title' => 'Stage', 'city' => 'Utrecht'];

        $this->postJson('/api/vacancy-submissions', $base)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['url', 'file']);

        $this->post('/api/vacancy-submissions', [...$base, 'file' => UploadedFile::fake()->create('virus.exe', 10)], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');
    }

    public function test_an_admin_approves_a_submission_for_an_existing_company(): void
    {
        $company = Company::factory()->create();
        $location = Address::factory()->for($company)->create();
        $submission = VacancySubmission::factory()->create(['company_id' => $company->id, 'title' => 'Stage backend']);

        $this->actingAs($admin = $this->admin());
        Livewire::test(ManageVacancySubmissions::class)
            ->callTableAction('approve', $submission)
            ->assertHasNoTableActionErrors();

        $submission->refresh();
        $vacancy = $submission->vacancy;
        $this->assertSame(ClaimStatus::Approved, $submission->status);
        $this->assertSame('Stage backend', $vacancy->title);
        $this->assertTrue($vacancy->company->is($company));
        $this->assertEquals([$location->id], $vacancy->addresses->pluck('id')->all());
        $this->assertTrue($vacancy->is_active);
        $this->assertSame('gold', $vacancy->verificationLevel()); // net door de beheerder bekeken

        $this->getJson('/api/companies')->assertJsonPath('data.0.vacancies.0.title', 'Stage backend');
    }

    public function test_approving_can_create_a_new_company_with_a_geocoded_address(): void
    {
        config(['services.maptiler.key' => 'test']);
        Http::fake(['api.maptiler.com/*' => Http::response(['features' => [['place_name' => 'Utrecht', 'center' => [5.12, 52.09]]]])]);
        $submission = VacancySubmission::factory()->create(['company_name' => 'Nieuwe Startup', 'city' => 'Utrecht']);

        $this->actingAs($this->admin());
        Livewire::test(ManageVacancySubmissions::class)
            ->callTableAction('approve', $submission, data: ['new_company' => true, 'address_line_1' => 'Oudegracht 1'])
            ->assertHasNoTableActionErrors();

        $company = Company::where('name', 'Nieuwe Startup')->sole();
        $this->assertSame(52.09, $company->addresses->first()->latitude);
        $this->assertSame(1, $company->vacancies()->count());
    }

    public function test_contact_persons_show_their_job_title(): void
    {
        $company = Company::factory()->create();
        Vacancy::factory()->for($company)->create();
        $company->contactPersons()->create(['name' => 'Sanne', 'job_title' => 'Stagebegeleider']);

        $this->getJson('/api/companies')->assertJsonPath('data.0.contact_persons.0.job_title', 'Stagebegeleider');
    }
}
