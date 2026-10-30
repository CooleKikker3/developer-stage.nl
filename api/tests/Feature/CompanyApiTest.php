<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Company;
use App\Models\EducationLevel;
use App\Models\Review;
use App\Models\Tag;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_companies_with_vacancies_and_locations(): void
    {
        $company = Company::factory()->create(['name' => 'Pixel Partners']);
        $utrecht = Address::factory()->for($company)->create(['city' => 'Utrecht', 'latitude' => 52.09, 'longitude' => 5.12]);
        Address::factory()->for($company)->create(['city' => 'Amsterdam']);

        $vacancy = Vacancy::factory()->for($company)->create([
            'title' => 'Vue developer',
            'type' => 'graduation',
        ]);
        $vacancy->addresses()->attach($utrecht);
        $vacancy->tags()->attach(Tag::create(['name' => 'Vue']));
        // De standaardniveaus komen uit de migration; in willekeurige volgorde koppelen
        $vacancy->levels()->attach(EducationLevel::whereIn('slug', ['wo-master', 'mbo-4', 'hbo-bachelor'])->pluck('id'));

        $this->getJson('/api/companies')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'pixel-partners')
            ->assertJsonPath('data.0.addresses.0.coordinates', [5.12, 52.09])
            ->assertJsonCount(2, 'data.0.addresses')
            ->assertJsonPath('data.0.vacancies.0.title', 'Vue developer')
            ->assertJsonPath('data.0.vacancies.0.type', 'graduation')
            // Altijd in vaste volgorde: MBO ... HBO ... WO
            ->assertJsonPath('data.0.vacancies.0.levels.*.name', ['MBO 4', 'HBO Bachelor', 'WO Master'])
            ->assertJsonPath('data.0.vacancies.0.tags.0.slug', 'vue')
            ->assertJsonPath('data.0.vacancies.0.address_ids', [$utrecht->id]);
    }

    public function test_inactive_vacancies_are_hidden_but_companies_without_vacancies_stay_for_open_applications(): void
    {
        $open = Company::factory()->create(['name' => 'Heeft vacature']);
        Vacancy::factory()->for($open)->create(['title' => 'Open']);
        Vacancy::factory()->for($open)->inactive()->create(['title' => 'Gesloten']);

        $full = Company::factory()->create(['name' => 'Zit vol']);
        Vacancy::factory()->for($full)->inactive()->create();

        $this->getJson('/api/companies')
            ->assertOk()
            ->assertJsonPath('data.*.name', ['Heeft vacature', 'Zit vol'])
            ->assertJsonCount(1, 'data.0.vacancies')
            ->assertJsonPath('data.0.vacancies.0.title', 'Open')
            ->assertJsonCount(0, 'data.1.vacancies');
    }

    public function test_it_counts_vacancies_of_the_last_year_including_inactive_ones(): void
    {
        $company = Company::factory()->create();
        Vacancy::factory()->for($company)->create();
        Vacancy::factory()->for($company)->inactive()->create(['created_at' => now()->subMonths(6)]);
        Vacancy::factory()->for($company)->inactive()->create(['created_at' => now()->subMonths(13)]);

        $this->getJson('/api/companies')->assertJsonPath('data.0.vacancies_last_year', 2);
    }

    public function test_it_shows_the_average_rating(): void
    {
        $company = Company::factory()->create();
        Vacancy::factory()->for($company)->create();
        Review::factory()->for($company)->create(['rating' => 5]);
        Review::factory()->for($company)->create(['rating' => 4]);

        $this->getJson('/api/companies')
            ->assertJsonPath('data.0.rating.average', 4.5)
            ->assertJsonPath('data.0.rating.count', 2);
    }

    public function test_the_quality_mark_is_gold_for_14_days_then_silver_until_30_days(): void
    {
        $company = Company::factory()->create();
        foreach (['A goud' => 13, 'B zilver' => 15, 'C zilver' => 29, 'D verlopen' => 31, 'E nooit' => null] as $title => $daysAgo) {
            Vacancy::factory()->for($company)->create(['title' => $title])
                ->forceFill(['verified_at' => $daysAgo === null ? null : now()->subDays($daysAgo)])->save();
        }

        $this->getJson('/api/companies')
            ->assertJsonPath('data.0.vacancies.0.verification_level', 'gold')
            ->assertJsonPath('data.0.vacancies.1.verification_level', 'silver')
            ->assertJsonPath('data.0.vacancies.2.verification_level', 'silver')
            ->assertJsonPath('data.0.vacancies.3.verification_level', null)
            ->assertJsonPath('data.0.vacancies.3.is_verified', false)
            ->assertJsonPath('data.0.vacancies.4.verification_level', null);
    }

    public function test_slug_is_generated_from_name(): void
    {
        $company = Company::factory()->create(['name' => 'Café & Code B.V.']);

        $this->assertSame('cafe-code-bv', $company->slug);
    }
}
