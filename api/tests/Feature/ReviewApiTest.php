<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewApiTest extends TestCase
{
    use RefreshDatabase;

    private function validReview(array $overrides = []): array
    {
        return [
            'rating' => 4,
            'title' => 'Leerzame stage',
            'body' => 'Ik heb veel geleerd van mijn begeleider en de code reviews.',
            ...$overrides,
        ];
    }

    public function test_anyone_can_read_reviews_and_they_are_anonymous(): void
    {
        $company = Company::factory()->create(['name' => 'Pixel']);
        $author = User::factory()->create(['name' => 'Sam de Vries', 'email' => 'sam@example.com']);
        Review::factory()->for($company)->for($author)->create(['title' => 'Top']);

        $this->getJson('/api/companies/pixel/reviews')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Top')
            ->assertJsonPath('data.0.is_mine', false)
            ->assertJsonMissingPath('data.0.author')
            ->assertDontSee('Sam')
            ->assertDontSee('sam@example.com')
            ->assertJsonMissingPath('data.0.user_id');
    }

    public function test_without_a_stage_pass_the_review_text_is_locked(): void
    {
        $company = Company::factory()->create(['name' => 'Pixel']);
        Review::factory()->for($company)->create(['rating' => 5, 'title' => 'Top', 'body' => 'Geheime ervaring van een stagiair.', 'company_response' => 'Dank je!']);

        // Sterren en titel ziet iedereen, de tekst en de reactie van het bedrijf niet
        $this->getJson('/api/companies/pixel/reviews')
            ->assertJsonPath('data.0.rating', 5)
            ->assertJsonPath('data.0.title', 'Top')
            ->assertJsonPath('data.0.locked', true)
            ->assertJsonPath('data.0.body', null)
            ->assertJsonPath('data.0.has_company_response', true)
            ->assertDontSee('Geheime ervaring')
            ->assertDontSee('Dank je!');

        // Met de Stagepas wel
        $student = User::factory()->create();
        $student->forceFill(['pass_purchased_at' => now()])->save();
        Sanctum::actingAs($student);
        $this->getJson('/api/companies/pixel/reviews')
            ->assertJsonPath('data.0.locked', false)
            ->assertJsonPath('data.0.body', 'Geheime ervaring van een stagiair.')
            ->assertJsonPath('data.0.company_response', 'Dank je!');
    }

    public function test_your_own_review_is_never_locked(): void
    {
        $company = Company::factory()->create(['name' => 'Pixel']);
        $student = User::factory()->create();
        Review::factory()->for($company)->for($student)->create(['body' => 'Mijn eigen verhaal over de stage.']);

        Sanctum::actingAs($student);
        $this->getJson('/api/companies/pixel/reviews')
            ->assertJsonPath('data.0.locked', false)
            ->assertJsonPath('data.0.body', 'Mijn eigen verhaal over de stage.');
    }

    public function test_guests_cannot_write_a_review(): void
    {
        Company::factory()->create(['name' => 'Pixel']);

        $this->putJson('/api/companies/pixel/review', $this->validReview())->assertUnauthorized();
    }

    public function test_a_student_writes_one_review_per_company_and_can_update_it(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        Company::factory()->create(['name' => 'Pixel']);

        $this->putJson('/api/companies/pixel/review', $this->validReview())->assertCreated();
        $this->putJson('/api/companies/pixel/review', $this->validReview(['rating' => 2]))->assertOk();

        $this->assertSame(1, $user->reviews()->count());
        $this->assertSame(2, $user->reviews()->first()->rating);

        $this->getJson('/api/companies/pixel/reviews')->assertJsonPath('data.0.is_mine', true);
    }

    public function test_review_is_validated(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Company::factory()->create(['name' => 'Pixel']);

        $this->putJson('/api/companies/pixel/review', $this->validReview(['rating' => 6, 'body' => 'Kort']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rating', 'body']);
    }

    public function test_a_student_can_delete_their_own_review_only(): void
    {
        $user = Sanctum::actingAs(User::factory()->create());
        $company = Company::factory()->create(['name' => 'Pixel']);
        $mine = Review::factory()->for($company)->for($user)->create();
        $other = Review::factory()->for($company)->create();

        $this->deleteJson('/api/companies/pixel/review')->assertNoContent();

        $this->assertModelMissing($mine);
        $this->assertModelExists($other);
    }
}
