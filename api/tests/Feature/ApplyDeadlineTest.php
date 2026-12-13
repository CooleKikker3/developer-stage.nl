<?php

namespace Tests\Feature;

use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplyDeadlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_deadline_is_shown_and_expired_vacancies_close_at_night(): void
    {
        $open = Vacancy::factory()->create(['apply_deadline' => today()]);
        $expired = Vacancy::factory()->create(['apply_deadline' => today()->subDay()]);
        $noDeadline = Vacancy::factory()->create();

        $deadlines = collect($this->getJson('/api/companies')->json('data'))->flatMap(fn ($company) => $company['vacancies'])->pluck('apply_deadline', 'id');
        $this->assertSame(today()->toDateString(), $deadlines[$open->id]);
        $this->assertNull($deadlines[$noDeadline->id]);

        $this->artisan('vacancies:close-expired')->assertSuccessful();

        $this->assertTrue($open->refresh()->is_active); // vandaag is de laatste dag: nog open
        $this->assertFalse($expired->refresh()->is_active);
        $this->assertTrue($noDeadline->refresh()->is_active);
    }
}
