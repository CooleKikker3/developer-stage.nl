<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vacancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Telt hoe vaak een vacature bekeken wordt en hoe vaak iemand doorklikt om te solliciteren.
 * Anoniem: er wordt niets over de bezoeker opgeslagen. De kaart stuurt per bezoek één keer per vacature.
 */
class VacancyStatsController extends Controller
{
    public function store(Request $request, Vacancy $vacancy)
    {
        $data = $request->validate(['type' => ['required', 'in:view,click']]);

        if ($vacancy->is_active) {
            // Via de querybuilder: telt op zonder "bijgewerkt op" van de vacature te veranderen
            DB::table('vacancies')->where('id', $vacancy->id)->increment($data['type'] === 'view' ? 'view_count' : 'click_count');
        }

        return response()->noContent();
    }
}
