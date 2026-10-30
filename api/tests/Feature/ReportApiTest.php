<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Filament\Pages\VerifyVacancies;
use App\Filament\Resources\Reports\Pages\ManageReports;
use App\Models\Company;
use App\Models\Report;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class ReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_report(): void
    {
        $vacancy = Vacancy::factory()->create();

        $this->postJson("/api/vacancies/{$vacancy->id}/reports", ['reason' => 'vacancy_gone'])->assertUnauthorized();
    }

    public function test_a_user_can_report_a_vacancy(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        $vacancy = Vacancy::factory()->create();

        $this->postJson("/api/vacancies/{$vacancy->id}/reports", ['reason' => 'vacancy_gone', 'comment' => 'Link geeft 404'])
            ->assertCreated();

        $report = Report::sole();
        $this->assertTrue($report->reportable->is($vacancy));
        $this->assertSame('vacancy', $report->reportable_type);
        $this->assertTrue($report->user->is($user));
        $this->assertSame(ReportStatus::Open, $report->status);
    }

    public function test_a_user_can_report_a_company(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $company = Company::factory()->create(['name' => 'Pixel']);

        $this->postJson('/api/companies/pixel/reports', ['reason' => 'bad_treatment'])->assertCreated();

        $this->assertTrue(Report::sole()->reportable->is($company));
    }

    public function test_reason_must_fit_the_target_and_other_needs_a_comment(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Company::factory()->create(['name' => 'Pixel']);

        // "Vacature bestaat niet meer" kan niet bij een bedrijf
        $this->postJson('/api/companies/pixel/reports', ['reason' => 'vacancy_gone'])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');

        $this->postJson('/api/companies/pixel/reports', ['reason' => 'other'])
            ->assertUnprocessable()->assertJsonValidationErrors('comment');
    }

    public function test_reporting_twice_updates_the_open_report(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $vacancy = Vacancy::factory()->create();

        $this->postJson("/api/vacancies/{$vacancy->id}/reports", ['reason' => 'incorrect_info'])->assertCreated();
        $this->postJson("/api/vacancies/{$vacancy->id}/reports", ['reason' => 'vacancy_gone'])->assertOk();

        $this->assertSame('vacancy_gone', Report::sole()->reason->value);
    }

    public function test_reported_vacancies_come_first_in_the_verification_queue_and_get_handled(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        Vacancy::factory()->create(['title' => 'Nooit gecontroleerd']);
        $reported = Vacancy::factory()->verified()->create(['title' => 'Gemeld']);
        $report = Report::factory()->create(['reportable_id' => $reported->id]);

        $this->assertSame('Gemeld', Vacancy::verificationQueue()->first()->title);

        Livewire::test(VerifyVacancies::class)
            ->assertSee('gemeld als')
            ->callAction('gone');

        $this->assertFalse($reported->refresh()->is_active);
        $this->assertSame(ReportStatus::Resolved, $report->refresh()->status);
    }

    public function test_admins_can_handle_reports(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        $report = Report::factory()->create();

        $this->get('/admin/reports')->assertOk();

        Livewire::test(ManageReports::class)
            ->assertCanSeeTableRecords([$report])
            ->callTableAction('dismiss', $report);

        $report->refresh();
        $this->assertSame(ReportStatus::Dismissed, $report->status);
        $this->assertTrue($report->handler->is($admin));
    }
}
