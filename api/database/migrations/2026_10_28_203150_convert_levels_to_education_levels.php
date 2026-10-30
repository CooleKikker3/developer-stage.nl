<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Opleidingsniveaus worden een beheerbare lijst (net als technieken) in plaats van vaste waarden.
 * Bestaande vacatures gaan mee: "hbo" wordt "HBO Bachelor".
 */
return new class extends Migration
{
    // Standaardniveaus, in de volgorde waarin ze overal getoond worden
    private const DEFAULTS = [
        'mbo-2' => 'MBO 2',
        'mbo-3' => 'MBO 3',
        'mbo-4' => 'MBO 4',
        'hbo-bachelor' => 'HBO Bachelor',
        'hbo-master' => 'HBO Master',
        'wo-bachelor' => 'WO Bachelor',
        'wo-master' => 'WO Master',
    ];

    // Oude waarde => nieuwe slug
    private const RENAMED = ['hbo' => 'hbo-bachelor'];

    public function up(): void
    {
        Schema::create('education_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $order = 0;
        foreach (self::DEFAULTS as $slug => $name) {
            DB::table('education_levels')->insert([
                'name' => $name, 'slug' => $slug, 'sort_order' => ++$order,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Schema::create('education_level_vacancy', function (Blueprint $table) {
            $table->foreignId('education_level_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vacancy_id')->constrained()->cascadeOnDelete();
            $table->primary(['education_level_id', 'vacancy_id']);
        });

        // Bestaande niveaus van vacatures overzetten
        $ids = DB::table('education_levels')->pluck('id', 'slug');
        foreach (DB::table('vacancies')->whereNotNull('levels')->get(['id', 'levels']) as $vacancy) {
            foreach (json_decode($vacancy->levels, true) ?? [] as $old) {
                $id = $ids[self::RENAMED[$old] ?? $old] ?? null;
                if ($id) {
                    DB::table('education_level_vacancy')->insertOrIgnore(['education_level_id' => $id, 'vacancy_id' => $vacancy->id]);
                }
            }
        }

        Schema::table('vacancies', function (Blueprint $table) {
            $table->dropColumn('levels');
        });
    }

    public function down(): void
    {
        Schema::table('vacancies', function (Blueprint $table) {
            $table->json('levels')->nullable();
        });

        $renamedBack = array_flip(self::RENAMED);
        $rows = DB::table('education_level_vacancy')
            ->join('education_levels', 'education_levels.id', '=', 'education_level_vacancy.education_level_id')
            ->get(['vacancy_id', 'slug'])
            ->groupBy('vacancy_id');
        foreach ($rows as $vacancyId => $levels) {
            $slugs = $levels->map(fn ($row) => $renamedBack[$row->slug] ?? $row->slug)->unique()->values();
            DB::table('vacancies')->where('id', $vacancyId)->update(['levels' => $slugs->toJson()]);
        }

        Schema::dropIfExists('education_level_vacancy');
        Schema::dropIfExists('education_levels');
    }
};
