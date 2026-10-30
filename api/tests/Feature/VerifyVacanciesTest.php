<?php

namespace Tests\Feature;

use App\Filament\Pages\VerifyVacancies;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VerifyVacanciesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($this->admin);
    }

    public function test_it_shows_active_vacancies_never_or_longest_ago_verified_first(): void
    {
        $recent = Vacancy::factory()->create(['title' => 'Recent']);
        $old = Vacancy::factory()->create(['title' => 'Oud']);
        $never = Vacancy::factory()->create(['title' => 'Nooit']);
        Vacancy::factory()->inactive()->create(['title' => 'Inactief']);
        $recent->forceFill(['verified_at' => now()->subDay()])->save();
        $old->forceFill(['verified_at' => now()->subDays(60)])->save();

        $this->assertSame(
            ['Nooit', 'Oud', 'Recent'],
            Vacancy::verificationQueue()->pluck('title')->all(),
        );

        $this->get('/admin/verify-vacancies')->assertOk()->assertSee('Nooit');
    }

    public function test_still_exists_renews_the_quality_mark_and_shows_the_next_one(): void
    {
        $first = Vacancy::factory()->create(['title' => 'Eerste']);
        Vacancy::factory()->create(['title' => 'Tweede']);

        Livewire::test(VerifyVacancies::class)
            ->assertSee('Eerste')
            ->callAction('stillExists')
            ->assertSee('Tweede');

        $first->refresh();
        $this->assertSame('gold', $first->verificationLevel());
        $this->assertTrue($first->is_active);
        $this->assertSame($this->admin->id, $first->verified_by);
    }

    public function test_gone_makes_the_vacancy_inactive(): void
    {
        $vacancy = Vacancy::factory()->create();

        Livewire::test(VerifyVacancies::class)->callAction('gone');

        $this->assertFalse($vacancy->refresh()->is_active);
    }

    public function test_skip_moves_on_without_changing_anything(): void
    {
        $first = Vacancy::factory()->create(['title' => 'Eerste']);
        Vacancy::factory()->create(['title' => 'Tweede']);

        Livewire::test(VerifyVacancies::class)
            ->callAction('skip')
            ->assertSee('Tweede')
            ->assertDontSee('Eerste');

        $this->assertNull($first->refresh()->verified_at);
    }
}
