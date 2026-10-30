<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Filament\Company\Resources\MyCompany\Pages\EditMyCompany;
use App\Filament\Resources\Companies\RelationManagers\VacanciesRelationManager;
use App\Mail\DirectApplicationConfirmation;
use App\Mail\DirectApplicationMail;
use App\Models\Address;
use App\Models\Company;
use App\Models\DirectApplication;
use App\Models\User;
use App\Models\Vacancy;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class DirectApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function vacancy(array $fields = ['cv' => 'required', 'motivation' => 'optional', 'phone' => 'off']): Vacancy
    {
        return Vacancy::factory()->create([
            'title' => 'Stage frontend',
            'direct_apply' => true,
            'apply_email' => 'hr@pixel.example',
            'apply_fields' => $fields,
        ]);
    }

    private function apply(Vacancy $vacancy, array $data)
    {
        return $this->post("/api/vacancies/{$vacancy->id}/apply", $data, ['Accept' => 'application/json']);
    }

    public function test_the_api_tells_which_fields_the_company_wants(): void
    {
        $vacancy = $this->vacancy();
        Address::factory()->for($vacancy->company)->create();

        $response = $this->getJson('/api/companies')->assertOk();

        $this->assertTrue($response->json('data.0.vacancies.0.direct_apply'));
        $this->assertSame(
            [['key' => 'cv', 'required' => true], ['key' => 'motivation', 'required' => false]],
            collect($response->json('data.0.vacancies.0.apply_fields'))->map(fn (array $field) => Arr::only($field, ['key', 'required']))->all(),
        );
        $response->assertDontSee('hr@pixel.example'); // het e-mailadres blijft geheim
    }

    public function test_a_student_applies_and_the_company_gets_an_email_with_the_files(): void
    {
        Mail::fake();
        Storage::fake('local');
        $student = Sanctum::actingAs(User::factory()->create(['name' => 'Sam Jansen', 'email' => 'sam@example.com']));
        $vacancy = $this->vacancy();

        $this->apply($vacancy, [
            'cv' => UploadedFile::fake()->create('mijn-cv.pdf', 300, 'application/pdf'),
            'motivation' => "Ik wil graag bij jullie leren.\nVooral React.",
        ])->assertCreated();

        Mail::assertSent(DirectApplicationMail::class, function (DirectApplicationMail $mail) {
            $mail->assertHasReplyTo('sam@example.com');
            $this->assertSame(['CV - Sam Jansen.pdf'], collect($mail->attachments())->pluck('as')->all());
            $mail->assertSeeInHtml('Ik wil graag bij jullie leren.');

            return $mail->hasTo('hr@pixel.example');
        });
        Mail::assertSent(DirectApplicationConfirmation::class, fn ($mail) => $mail->hasTo('sam@example.com'));

        // Niets bewaard behalve wie/wanneer, en in "Mijn stages" op Gesolliciteerd
        Storage::disk('local')->assertDirectoryEmpty('/');
        $this->assertSame(1, DirectApplication::count());
        $this->assertSame(ApplicationStatus::Applied, $student->applications()->sole()->status);
    }

    public function test_required_fields_and_file_types_are_checked(): void
    {
        Mail::fake();
        Sanctum::actingAs(User::factory()->create());
        $vacancy = $this->vacancy();

        $this->apply($vacancy, ['motivation' => 'Zonder CV'])->assertUnprocessable()->assertJsonValidationErrors('cv');
        $this->apply($vacancy, ['cv' => UploadedFile::fake()->create('cv.exe', 10)])->assertUnprocessable()->assertJsonValidationErrors('cv');

        Mail::assertNothingSent();
    }

    public function test_fields_the_company_did_not_ask_for_are_not_sent(): void
    {
        Mail::fake();
        Sanctum::actingAs(User::factory()->create());

        $this->apply($this->vacancy(), [
            'cv' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'),
            'phone' => '0612345678', // staat op "niet vragen"
        ])->assertCreated();

        Mail::assertSent(DirectApplicationMail::class, fn ($mail) => ! array_key_exists('phone', $mail->answers));
    }

    public function test_you_can_only_apply_once(): void
    {
        Mail::fake();
        Sanctum::actingAs(User::factory()->create());
        $vacancy = $this->vacancy(['motivation' => 'required']);

        $this->apply($vacancy, ['motivation' => 'Eerste keer'])->assertCreated();
        $this->apply($vacancy, ['motivation' => 'Tweede keer'])->assertStatus(409);
    }

    public function test_it_only_works_when_enabled_and_for_students(): void
    {
        $vacancy = $this->vacancy();
        $this->apply($vacancy, [])->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $off = Vacancy::factory()->create(['direct_apply' => false]);
        $this->apply($off, [])->assertNotFound();

        $companyUser = User::factory()->create();
        $companyUser->forceFill(['company_id' => $vacancy->company_id])->save();
        Sanctum::actingAs($companyUser);
        $this->apply($vacancy, [])->assertForbidden();
    }

    public function test_a_company_turns_it_on_and_chooses_the_fields(): void
    {
        $company = Company::factory()->create(['email' => 'stage@pixel.example']);
        $location = Address::factory()->for($company)->create();
        $user = User::factory()->create();
        $user->forceFill(['company_id' => $company->id])->save();
        Filament::setCurrentPanel(Filament::getPanel('company'));

        $this->actingAs($user);
        Livewire::test(VacanciesRelationManager::class, ['ownerRecord' => $company, 'pageClass' => EditMyCompany::class])
            ->callTableAction('create', data: [
                'title' => 'Stage backend',
                'type' => 'work_placement',
                'places' => 1,
                'work_mode' => 'hybrid',
                'addresses' => [$location->id],
                'direct_apply' => true,
                'apply_email' => 'stage@pixel.example',
                'apply_fields' => ['cv' => 'required', 'portfolio' => 'optional', 'motivation' => 'off'],
            ])
            ->assertHasNoTableActionErrors();

        $vacancy = $company->vacancies()->sole();
        $this->assertTrue($vacancy->acceptsDirectApplications());
        $this->assertSame('required', $vacancy->apply_fields['cv']);
        $this->assertSame('optional', $vacancy->apply_fields['portfolio']);
    }
}
