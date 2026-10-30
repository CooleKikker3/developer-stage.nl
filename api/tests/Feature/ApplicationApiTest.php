<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApplicationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_see_applications(): void
    {
        $this->getJson('/api/applications')->assertUnauthorized();
    }

    public function test_a_student_can_save_a_vacancy_and_update_the_status(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        $vacancy = Vacancy::factory()->create(['title' => 'Vue developer']);

        $this->putJson("/api/applications/{$vacancy->id}")
            ->assertCreated()
            ->assertJsonPath('data.status', 'saved')
            ->assertJsonPath('data.vacancy.title', 'Vue developer')
            ->assertJsonPath('data.company.slug', $vacancy->company->slug);

        $this->putJson("/api/applications/{$vacancy->id}", ['status' => 'applied', 'notes' => 'Mail gestuurd'])
            ->assertOk()
            ->assertJsonPath('data.status', 'applied')
            ->assertJsonPath('data.notes', 'Mail gestuurd');

        $this->assertSame(1, $user->applications()->count());
    }

    public function test_status_must_be_valid(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $vacancy = Vacancy::factory()->create();

        $this->putJson("/api/applications/{$vacancy->id}", ['status' => 'onzin'])
            ->assertUnprocessable();
    }

    public function test_a_student_only_sees_their_own_applications(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        Application::factory()->for($user)->create();
        Application::factory()->create(); // van een andere student

        $this->getJson('/api/applications')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_saved_vacancies_stay_visible_when_they_become_inactive(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        $vacancy = Vacancy::factory()->inactive()->create(['title' => 'Zit vol']);
        Application::factory()->for($user)->for($vacancy)->create();

        $this->getJson('/api/applications')
            ->assertOk()
            ->assertJsonPath('data.0.vacancy.title', 'Zit vol')
            ->assertJsonPath('data.0.vacancy.is_active', false);
    }

    public function test_a_student_can_remove_a_vacancy(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        $application = Application::factory()->for($user)->create();

        $this->deleteJson("/api/applications/{$application->vacancy_id}")->assertNoContent();

        $this->assertModelMissing($application);
    }
}
