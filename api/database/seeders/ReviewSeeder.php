<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Fictieve stage-ervaringen van demo-studenten.
 */
class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $students = collect(['Sam Jansen', 'Noor de Vries', 'Daan Bakker'])
            ->map(fn (string $name) => User::factory()->create(['name' => $name]));

        $reviews = [
            'sitix-software-group' => [
                [5, 'Veel geleerd van de code reviews', 'Vanaf dag één meegedraaid in het team. Elke pull request kreeg uitgebreide feedback, daar heb ik enorm veel van geleerd. Begeleider had altijd tijd.'],
                [4, 'Leuk team, soms wat druk', 'Goede sfeer en interessante projecten. In drukke weken was er minder tijd voor begeleiding, maar je mocht altijd vragen stellen.'],
            ],
            'grachtcode' => [
                [4, 'Echte features gebouwd', 'Ik heb aan het klantdashboard gewerkt en mijn werk staat nu live. Hybride werken beviel goed, wel veel overleg via Slack.'],
            ],
            'waalweb' => [
                [5, 'Stage-academy is een aanrader', 'Je werkt samen met andere stagiairs aan klantprojecten met een vaste begeleider. Heel fijn als je net begint.'],
                [3, 'Prima, maar veel WordPress', 'Goede begeleiding, maar ik had gehoopt meer met Vue te doen. Vraag bij je sollicitatie goed na welke projecten je krijgt.'],
            ],
        ];

        foreach ($reviews as $slug => $companyReviews) {
            $company = Company::where('slug', $slug)->first();

            foreach ($companyReviews as $index => [$rating, $title, $body]) {
                $students[$index]->reviews()->create([
                    'company_id' => $company->id,
                    'rating' => $rating,
                    'title' => $title,
                    'body' => $body,
                ]);
            }
        }
    }
}
