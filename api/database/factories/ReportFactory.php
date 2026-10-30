<?php

namespace Database\Factories;

use App\Enums\ReportReason;
use App\Models\Report;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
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
            'reportable_type' => 'vacancy',
            'reportable_id' => Vacancy::factory(),
            'reason' => ReportReason::VacancyGone,
            'comment' => fake()->optional()->sentence(),
        ];
    }
}
