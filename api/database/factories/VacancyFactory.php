<?php

namespace Database\Factories;

use App\Enums\VacancyType;
use App\Enums\WorkMode;
use App\Models\Company;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vacancy>
 */
class VacancyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'title' => 'Stagiair '.fake()->randomElement(['Frontend', 'Backend', 'Full-stack', 'App']).' Developer',
            'description' => fake()->paragraph(),
            'type' => fake()->randomElement(VacancyType::cases()),
            'places' => fake()->numberBetween(1, 3),
            'work_mode' => fake()->randomElement(WorkMode::cases()),
            'allowance' => fake()->optional()->numberBetween(100, 600),
            'start_periods' => ['september'],
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function verified(): static
    {
        return $this->state(['verified_at' => now()]);
    }
}
