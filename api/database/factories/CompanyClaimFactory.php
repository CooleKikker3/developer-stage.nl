<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\CompanyClaim;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyClaim>
 */
class CompanyClaimFactory extends Factory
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
            'company_id' => Company::factory(),
            'company_name' => fake()->company(),
            'job_title' => 'HR-medewerker',
        ];
    }
}
