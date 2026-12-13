<?php

namespace Tests\Feature;

use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VacancyStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_views_and_clicks_are_counted_anonymously(): void
    {
        $vacancy = Vacancy::factory()->create();
        $updatedAt = $vacancy->updated_at;
        $this->travel(1)->hours();

        $this->postJson("/api/vacancies/{$vacancy->id}/stats", ['type' => 'view'])->assertNoContent();
        $this->postJson("/api/vacancies/{$vacancy->id}/stats", ['type' => 'view'])->assertNoContent();
        $this->postJson("/api/vacancies/{$vacancy->id}/stats", ['type' => 'click'])->assertNoContent();
        $this->postJson("/api/vacancies/{$vacancy->id}/stats", ['type' => 'iets'])->assertUnprocessable();

        $vacancy->refresh();
        $this->assertSame(2, $vacancy->view_count);
        $this->assertSame(1, $vacancy->click_count);
        $this->assertEquals($updatedAt, $vacancy->updated_at); // telt niet als "bijgewerkt"
    }

    public function test_inactive_vacancies_are_not_counted(): void
    {
        $vacancy = Vacancy::factory()->inactive()->create();

        $this->postJson("/api/vacancies/{$vacancy->id}/stats", ['type' => 'view'])->assertNoContent();

        $this->assertSame(0, $vacancy->refresh()->view_count);
    }
}
