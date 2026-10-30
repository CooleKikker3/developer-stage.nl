<?php

namespace App\Http\Controllers\Api;

use App\Enums\ReportReason;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Een bedrijf of vacature melden bij het team.
 */
class ReportController extends Controller
{
    public function company(Request $request, Company $company)
    {
        return $this->store($request, $company, 'company');
    }

    public function vacancy(Request $request, Vacancy $vacancy)
    {
        return $this->store($request, $vacancy, 'vacancy');
    }

    /**
     * @param  Company|Vacancy  $target
     */
    private function store(Request $request, Model $target, string $type)
    {
        $data = $request->validate([
            // Alleen redenen die bij een bedrijf/vacature horen
            'reason' => ['required', Rule::enum(ReportReason::class)->only(ReportReason::for($type))],
            // Bij "Anders" moet je uitleggen wat er aan de hand is
            'comment' => [Rule::requiredIf($request->input('reason') === ReportReason::Other->value), 'nullable', 'string', 'max:1000'],
        ]);

        // Heb je dit al gemeld en is dat nog niet afgehandeld? Dan bijwerken in plaats van dubbel melden.
        $report = $target->reports()->open()->where('user_id', $request->user()->id)->first()
            ?? $target->reports()->make();

        $report->fill($data);
        $report->user()->associate($request->user());
        $report->save();

        return response()->json([
            'message' => 'Bedankt voor je melding! Ons team bekijkt hem zo snel mogelijk.',
        ], $report->wasRecentlyCreated ? 201 : 200);
    }
}
