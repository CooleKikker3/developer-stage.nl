<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Let op: deze accounts hebben wachtwoord "password". Alleen voor lokaal ontwikkelen!
     */
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Beheerder',
            'email' => 'pctcoen@gmail.com',
        ]);
        $admin->forceFill(['is_admin' => true])->save();

        User::factory()->create([
            'name' => 'Test Student',
            'email' => 'student@example.com',
        ]);

        $this->call([CompanySeeder::class, ReviewSeeder::class]);

        $this->seedCompanyAccounts();
        $this->seedLinkChecks();
        $this->seedSubmission();
    }

    // Een door een student ingestuurde vacature, nog niet goedgekeurd
    private function seedSubmission(): void
    {
        User::where('email', 'student@example.com')->first()->vacancySubmissions()->create([
            'company_name' => 'Bytebrouwerij',
            'title' => 'Stagiair backend (PHP)',
            'city' => 'Utrecht',
            'type' => 'work_placement',
            'url' => 'https://bytebrouwerij.example/vacatures/stage-backend',
            'description' => 'Gezien op LinkedIn. Ze zoeken een MBO 4-stagiair voor hun API-team.',
        ]);
    }

    // Een goedgekeurd bedrijfsaccount (Waalweb) en een openstaande claim (Grachtcode)
    private function seedCompanyAccounts(): void
    {
        $waalweb = Company::where('slug', 'waalweb')->first();
        $waalweb->forceFill(['claimed_at' => now()->subWeeks(2)])->save();
        User::factory()->create(['name' => 'Waalweb HR', 'email' => 'bedrijf@example.com'])
            ->forceFill(['company_id' => $waalweb->id])->save();

        $grachtcode = Company::where('slug', 'grachtcode')->first();
        User::factory()->create(['name' => 'Lisa (Grachtcode)', 'email' => 'lisa@grachtcode.example'])
            ->companyClaims()->create([
                'company_id' => $grachtcode->id,
                'company_name' => $grachtcode->name,
                'job_title' => 'Recruiter',
                'message' => 'Wij willen onze vacatures graag zelf bijhouden.',
            ]);
    }

    // Voorbeelden van de automatische linkcheck (de demolinks bestaan niet echt)
    private function seedLinkChecks(): void
    {
        Vacancy::where('url', 'like', '%havenlogic%')->first()?->forceFill([
            'link_checked_at' => now()->subHours(5), 'link_status' => 'broken', 'link_detail' => 'HTTP 404',
        ])->saveQuietly();

        Vacancy::where('url', 'like', '%grachtcode%')->first()?->forceFill([
            'link_checked_at' => now()->subHours(5), 'link_status' => 'redirected', 'link_detail' => 'https://grachtcode.example/werken-bij',
        ])->saveQuietly();

        Vacancy::where('url', 'like', '%pixelbakkerij%')->first()?->forceFill([
            'link_checked_at' => now()->subHours(5), 'link_status' => 'ok',
        ])->saveQuietly();
    }
}
