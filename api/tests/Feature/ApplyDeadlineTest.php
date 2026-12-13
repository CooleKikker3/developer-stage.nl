<?php

namespace Tests\Feature;

use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplyDeadlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_deadline_is_shown_and_vacancies_close_two_days_after_it(): void
    {
        $today = Vacancy::factory()->create(['apply_deadline' => today()]);
        $twoDaysAgo = Vacancy::factory()->create(['apply_deadline' => today()->subDays(2)]);
        $threeDaysAgo = Vacancy::factory()->create(['apply_deadline' => today()->subDays(3)]);
        $noDeadline = Vacancy::factory()->create();

        $deadlines = collect($this->getJson('/api/companies')->json('data'))->flatMap(fn ($company) => $company['vacancies'])->pluck('apply_deadline', 'id');
        $this->assertSame(today()->toDateString(), $deadlines[$today->id]);
        $this->assertNull($deadlines[$noDeadline->id]);

        $this->artisan('vacancies:close-expired')->assertSuccessful();

        $this->assertTrue($today->refresh()->is_active);
        $this->assertTrue($twoDaysAgo->refresh()->is_active); // nog binnen de 2 dagen marge
        $this->assertFalse($threeDaysAgo->refresh()->is_active);
        $this->assertTrue($noDeadline->refresh()->is_active);
    }
}
