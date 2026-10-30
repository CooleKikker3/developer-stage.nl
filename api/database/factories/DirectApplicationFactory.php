<?php

namespace Database\Factories;

use App\Models\DirectApplication;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DirectApplication>
 */
class DirectApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vacancy_id' => Vacancy::factory(),
            'user_id' => User::factory(),
            'sent_to' => fake()->companyEmail(),
        ];
    }
}
