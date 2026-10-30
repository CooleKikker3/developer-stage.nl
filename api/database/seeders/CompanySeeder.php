<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\EducationLevel;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * De twee bedrijven uit het oude data.json, plus fictieve demobedrijven
 * zodat er op de kaart en in de filters iets te zien is.
 *
 * Bij een vacature verwijst 'at' naar de vestigingen (positie in 'addresses', vanaf 0).
 * 'created_months_ago' maakt een vacature ouder (voor de telling "vacatures in het afgelopen jaar").
 */
class CompanySeeder extends Seeder
{
    public function run(): void
    {
        // Wisselende controledata, zodat de controlepagina en het keurmerk iets te tonen hebben.
        // null = nog nooit gecontroleerd, anders: zoveel dagen geleden.
        $verifiedDaysAgo = [3, null, 18, 45, 1, null, 70, 8, 25, 12];
        $admin = User::where('is_admin', true)->first();
        $i = 0;

        foreach ($this->companies() as $data) {
            $company = Company::create(collect($data)->except(['addresses', 'contact_persons', 'vacancies'])->all());

            $addresses = $company->addresses()->createMany($data['addresses']);
            $company->contactPersons()->createMany($data['contact_persons'] ?? []);

            foreach ($data['vacancies'] as $vacancyData) {
                $vacancy = $company->vacancies()->create(collect($vacancyData)->except(['at', 'tags', 'levels', 'created_months_ago'])->all());

                $daysAgo = $verifiedDaysAgo[$i++ % count($verifiedDaysAgo)];
                $vacancy->forceFill([
                    'verified_at' => $daysAgo === null ? null : now()->subDays($daysAgo),
                    'verified_by' => $daysAgo === null ? null : $admin?->id,
                    'created_at' => now()->subMonths($vacancyData['created_months_ago'] ?? 0),
                ])->save();

                $vacancy->addresses()->sync(collect($vacancyData['at'] ?? [0])->map(fn (int $index) => $addresses[$index]->id));
                $vacancy->tags()->sync(collect($vacancyData['tags'])->map(fn (string $name) => Tag::firstOrCreate(['name' => $name])->id));
                // Niveaus bestaan al (aangemaakt in de migration), dus opzoeken op slug
                $vacancy->levels()->sync(EducationLevel::whereIn('slug', $vacancyData['levels'] ?? [])->pluck('id'));
            }
        }
    }

    private function companies(): array
    {
        return [
            // Uit het oorspronkelijke data.json
            [
                'name' => 'Sitix Software Group',
                'description' => 'Bij Sitix Software Group bouwen we B2B software voor grote bedrijven',
                'phone_1' => '06-26869897', 'email' => 'info@glu.nl',
                'website' => 'https://glu.nl/', 'linkedin' => 'https://linkedin.com/',
                'instagram' => 'https://instagram.com/', 'facebook' => 'https://facebook.com',
                'addresses' => [
                    ['name' => 'Hoofdvestiging', 'address_line_1' => 'Vondellaan', 'zip_code' => 'BlaBla', 'city' => 'Utrecht', 'longitude' => 5.1105, 'latitude' => 52.0830],
                    ['name' => '2e Vestiging', 'address_line_1' => 'Wilhelminastraat 7', 'zip_code' => '2162KH', 'city' => 'Utrecht', 'longitude' => 5.12142, 'latitude' => 52.090737],
                ],
                'contact_persons' => [
                    ['name' => 'Coen Vink', 'job_title' => 'Stagecoördinator', 'phone' => '06-26869897', 'email' => 'covink@glu.nl'],
                ],
                'vacancies' => [
                    [
                        'title' => 'Full-stack developer (Laravel + Vue)',
                        'description' => 'Je bouwt mee aan ons klantportaal: van database tot interface. Je werkt in een team van vijf developers en doet mee aan stand-ups en code reviews.',
                        'type' => 'work_placement', 'places' => 2, 'work_mode' => 'hybrid', 'allowance' => 400,
                        'levels' => ['mbo-4'], 'start_periods' => ['september', 'februari'],
                        'at' => [0, 1], 'tags' => ['PHP', 'Laravel', 'Vue', 'SQL'],
                    ],
                    [
                        'title' => 'Stagiair QA & testautomatisering',
                        'type' => 'work_placement', 'is_active' => false, 'created_months_ago' => 14,
                        'levels' => ['mbo-4'], 'start_periods' => ['september'], 'tags' => ['PHP'],
                    ],
                    [
                        'title' => 'Stagiair Vue-componenten',
                        'type' => 'work_placement', 'is_active' => false, 'created_months_ago' => 7,
                        'levels' => ['mbo-4'], 'start_periods' => ['februari'], 'tags' => ['Vue'],
                    ],
                    [
                        'title' => 'Afstudeeropdracht: performance van onze API',
                        'description' => 'Onderzoek waarom sommige API-calls traag zijn en ontwerp en bouw een oplossing. Je presenteert je advies aan het development team.',
                        'type' => 'graduation', 'places' => 1, 'work_mode' => 'on_site', 'allowance' => 500,
                        'levels' => ['hbo-bachelor'], 'start_periods' => ['februari'],
                        'at' => [0], 'tags' => ['PHP', 'Laravel', 'SQL', 'Docker'],
                    ],
                ],
            ],
            [
                'name' => 'Grafisch Lyceum Utrecht',
                'description' => 'Het Grafisch Lyceum in Utrecht is een vakschool voor webdevelopers',
                'addresses' => [
                    ['name' => 'Hoofdgebouw', 'address_line_1' => 'Grafisch Lyceum', 'city' => 'Utrecht', 'longitude' => 5.02142, 'latitude' => 52.090737],
                ],
                'vacancies' => [
                    [
                        'title' => 'Stagiair onderwijsapps',
                        'type' => 'work_placement', 'is_active' => false, 'created_months_ago' => 8, // inactief: niet zichtbaar op de kaart
                        'levels' => ['mbo-3', 'mbo-4'], 'start_periods' => ['september'],
                        'tags' => ['JavaScript', 'PHP'],
                    ],
                ],
            ],

            // Fictieve demobedrijven
            [
                'name' => 'Pixelbakkerij',
                'description' => 'Klein webbureau dat websites en webshops bouwt voor lokale ondernemers.',
                'email' => 'stage@pixelbakkerij.example', 'website' => 'https://pixelbakkerij.example',
                'addresses' => [
                    ['name' => 'Kantoor', 'address_line_1' => 'Oudegracht 100', 'zip_code' => '3511AA', 'city' => 'Utrecht', 'longitude' => 5.1205, 'latitude' => 52.0895],
                ],
                'contact_persons' => [['name' => 'Sanne de Wit', 'job_title' => 'Stagebegeleider', 'email' => 'sanne@pixelbakkerij.example']],
                'vacancies' => [
                    [
                        'title' => 'WordPress developer',
                        'url' => 'https://pixelbakkerij.example/stage',
                        'description' => 'Je bouwt thema\'s en plugins voor klantwebsites en leert direct met klanten te praten.',
                        'type' => 'work_placement', 'places' => 1, 'work_mode' => 'on_site', 'allowance' => 250,
                        'levels' => ['mbo-3', 'mbo-4'], 'start_periods' => ['september', 'februari'],
                        'tags' => ['WordPress', 'PHP', 'JavaScript'],
                    ],
                ],
            ],
            [
                'name' => 'Grachtcode',
                'description' => 'Scale-up die een platform bouwt voor slimme energiemeters.',
                'email' => 'stage@grachtcode.example', 'website' => 'https://grachtcode.example',
                'addresses' => [
                    ['name' => 'Hoofdkantoor', 'address_line_1' => 'Keizersgracht 1', 'zip_code' => '1015AA', 'city' => 'Amsterdam', 'longitude' => 4.8952, 'latitude' => 52.3702],
                    ['name' => 'Hub Utrecht', 'address_line_1' => 'Croeselaan 1', 'zip_code' => '3521AA', 'city' => 'Utrecht', 'longitude' => 5.1090, 'latitude' => 52.0860],
                ],
                'vacancies' => [
                    [
                        'title' => 'Frontend developer (React)',
                        'url' => 'https://grachtcode.example/werken-bij/stage-frontend',
                        'description' => 'Je werkt aan het dashboard waarmee klanten hun energieverbruik zien.',
                        'type' => 'work_placement', 'places' => 2, 'work_mode' => 'hybrid', 'allowance' => 500,
                        'levels' => ['mbo-4', 'hbo-bachelor'], 'start_periods' => ['september', 'februari'],
                        'at' => [0, 1], 'tags' => ['TypeScript', 'React'],
                    ],
                    [
                        'title' => 'Afstuderen: realtime data van meters',
                        'description' => 'Ontwerp een systeem dat meterdata van duizenden huizen realtime verwerkt.',
                        'type' => 'graduation', 'places' => 1, 'work_mode' => 'hybrid', 'allowance' => 600,
                        'levels' => ['hbo-bachelor', 'wo-bachelor', 'wo-master'], 'start_periods' => ['september'],
                        'at' => [0], 'tags' => ['Node.js', 'Docker', 'TypeScript'],
                    ],
                ],
            ],
            [
                'name' => 'Havenlogic',
                'description' => 'Software voor planning en logistiek in de haven.',
                'email' => 'stage@havenlogic.example', 'website' => 'https://havenlogic.example',
                'addresses' => [
                    ['name' => 'Kantoor', 'address_line_1' => 'Wilhelminakade 10', 'zip_code' => '3072AA', 'city' => 'Rotterdam', 'longitude' => 4.4792, 'latitude' => 51.9225],
                ],
                'vacancies' => [
                    [
                        'title' => 'C# developer planningssoftware',
                        'url' => 'https://havenlogic.example/vacatures/stage-csharp',
                        'description' => 'Je bouwt features voor de planningstool die havenbedrijven dagelijks gebruiken.',
                        'type' => 'work_placement', 'places' => 2, 'work_mode' => 'on_site', 'allowance' => 450,
                        'levels' => ['mbo-4', 'hbo-bachelor'], 'start_periods' => ['februari'],
                        'tags' => ['C#', '.NET', 'SQL'],
                    ],
                ],
            ],
            [
                'name' => 'Duinstack',
                'description' => 'Bouwt apps voor gemeenten en overheden.',
                'email' => 'stage@duinstack.example',
                'addresses' => [
                    ['name' => 'Kantoor', 'address_line_1' => 'Spui 50', 'zip_code' => '2511AA', 'city' => 'Den Haag', 'longitude' => 4.3007, 'latitude' => 52.0705],
                ],
                'vacancies' => [
                    [
                        'title' => 'Afstuderen: toegankelijkheid van overheidsapps',
                        'description' => 'Onderzoek hoe toegankelijk onze apps zijn en verbeter ze volgens de WCAG-richtlijnen.',
                        'type' => 'graduation', 'places' => 1, 'work_mode' => 'hybrid', 'allowance' => 350,
                        'levels' => ['mbo-4', 'hbo-bachelor'], 'start_periods' => ['september'],
                        'tags' => ['Vue', 'Java'],
                    ],
                    [
                        'title' => 'Android developer',
                        'type' => 'work_placement', 'is_active' => false, 'created_months_ago' => 3, // inactief
                        'work_mode' => 'hybrid', 'levels' => ['mbo-4'], 'start_periods' => ['september'],
                        'tags' => ['Kotlin', 'Java'],
                    ],
                ],
            ],
            [
                'name' => 'Lichtstad Labs',
                'description' => 'Embedded software en dashboards voor slimme verlichting.',
                'email' => 'stage@lichtstadlabs.example',
                'addresses' => [
                    ['name' => 'Lab', 'address_line_1' => 'Strijp-S 5', 'zip_code' => '5617AA', 'city' => 'Eindhoven', 'longitude' => 5.4697, 'latitude' => 51.4416],
                ],
                'vacancies' => [
                    [
                        'title' => 'Afstuderen: dashboard voor lichtnetwerken',
                        'description' => 'Bouw een dashboard dat storingen in lichtnetwerken zichtbaar maakt.',
                        'type' => 'graduation', 'places' => 1, 'work_mode' => 'on_site', 'allowance' => 600,
                        'levels' => ['hbo-bachelor', 'hbo-master', 'wo-master'], 'start_periods' => ['september', 'februari'],
                        'tags' => ['Python', 'React'],
                    ],
                ],
            ],
            [
                'name' => 'Noorderbit',
                'description' => 'Remote-first team dat SaaS bouwt voor zorginstellingen.',
                'email' => 'stage@noorderbit.example',
                'addresses' => [
                    ['name' => 'Kantoor', 'address_line_1' => 'Grote Markt 1', 'zip_code' => '9711AA', 'city' => 'Groningen', 'longitude' => 6.5665, 'latitude' => 53.2194],
                ],
                'vacancies' => [
                    [
                        'title' => 'Laravel developer (remote)',
                        'description' => 'Je werkt vanuit huis mee aan ons roosterplatform voor de zorg. Eén keer per maand komt het team samen in Groningen.',
                        'type' => 'work_placement', 'places' => 2, 'work_mode' => 'remote', 'allowance' => 300,
                        'levels' => ['mbo-4', 'hbo-bachelor'], 'start_periods' => ['september'],
                        'tags' => ['PHP', 'Laravel', 'Vue', 'Docker'],
                    ],
                ],
            ],
            [
                'name' => 'Keistad Games',
                'description' => 'Indie gamestudio, werkt aan mobiele puzzelgames.',
                'email' => 'stage@keistadgames.example',
                'addresses' => [
                    ['name' => 'Studio', 'address_line_1' => 'Hof 1', 'zip_code' => '3811AA', 'city' => 'Amersfoort', 'longitude' => 5.3872, 'latitude' => 52.1561],
                ],
                'vacancies' => [
                    [
                        'title' => 'Game developer (Unity)',
                        'type' => 'work_placement', 'places' => 1, 'work_mode' => 'on_site',
                        'levels' => ['mbo-3', 'mbo-4'], 'start_periods' => ['februari'],
                        'tags' => ['Unity', 'C#'],
                    ],
                ],
            ],
            [
                'name' => 'Vechtdal Apps',
                'description' => 'Ontwikkelt mobiele apps voor de agrarische sector.',
                'email' => 'stage@vechtdalapps.example',
                'addresses' => [
                    ['name' => 'Kantoor', 'address_line_1' => 'Melkmarkt 1', 'zip_code' => '8011AA', 'city' => 'Zwolle', 'longitude' => 6.0944, 'latitude' => 52.5168],
                ],
                'vacancies' => [
                    [
                        'title' => 'App developer (Flutter)',
                        'type' => 'work_placement', 'is_active' => false, 'created_months_ago' => 5, // inactief: bedrijf niet op de kaart
                        'work_mode' => 'hybrid', 'allowance' => 200,
                        'levels' => ['mbo-2', 'mbo-3', 'mbo-4'], 'start_periods' => ['september', 'februari'],
                        'tags' => ['Flutter', 'Kotlin', 'Swift'],
                    ],
                ],
            ],
            [
                'name' => 'Waalweb',
                'description' => 'Full-service digitaal bureau met een eigen stage-academy.',
                'email' => 'stage@waalweb.example',
                'addresses' => [
                    ['name' => 'Kantoor Nijmegen', 'address_line_1' => 'Grote Markt 10', 'zip_code' => '6511AA', 'city' => 'Nijmegen', 'longitude' => 5.8528, 'latitude' => 51.8426],
                    ['name' => 'Kantoor Arnhem', 'address_line_1' => 'Jansplein 1', 'zip_code' => '6811AA', 'city' => 'Arnhem', 'longitude' => 5.9060, 'latitude' => 51.9840],
                ],
                'vacancies' => [
                    [
                        'title' => 'Junior webdeveloper (stage-academy)',
                        'url' => 'https://waalweb.example/academy',
                        // Demo van "direct solliciteren"
                        'direct_apply' => true, 'apply_email' => 'stage@waalweb.example',
                        'apply_fields' => ['cv' => 'required', 'motivation' => 'required', 'portfolio' => 'optional', 'availability' => 'optional'],
                        'description' => 'Samen met andere stagiairs bouw je echte klantprojecten, met een vaste begeleider.',
                        'type' => 'work_placement', 'places' => 4, 'work_mode' => 'hybrid', 'allowance' => 350,
                        'levels' => ['mbo-2', 'mbo-3', 'mbo-4'], 'start_periods' => ['september', 'februari'],
                        'at' => [0, 1], 'tags' => ['JavaScript', 'Vue', 'PHP'],
                    ],
                    [
                        'title' => 'Afstuderen: eigen CMS-plugin voor WordPress',
                        'type' => 'graduation', 'places' => 1, 'work_mode' => 'on_site', 'allowance' => 400,
                        'levels' => ['mbo-4', 'hbo-bachelor'], 'start_periods' => ['februari'],
                        'at' => [1], 'tags' => ['WordPress', 'PHP'],
                    ],
                ],
            ],
        ];
    }
}
