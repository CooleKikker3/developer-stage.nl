<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\VacancySubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VacancySubmission>
 */
class VacancySubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'company_name' => fake()->company(),
            'title' => 'Stagiair webdevelopment',
            'city' => 'Utrecht',
            'type' => 'work_placement',
            'url' => fake()->url(),
        ];
    }
}
