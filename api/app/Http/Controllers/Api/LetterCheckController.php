<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LetterCheck;
use App\Models\Vacancy;
use App\Services\LetterReviewer;
use App\Support\SeoUrls;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Brief- en CV-check (Stagepas): max. LetterCheck::perDay() per dag en LetterCheck::perPass() in totaal.
 */
class LetterCheckController extends Controller
{
    /** Al je checks, nieuwste eerst (voor het overzicht in het accountmenu) */
    public function index(Request $request)
    {
        $checks = $request->user()->letterChecks()->with('vacancy.company')->latest()->get();

        return [
            'data' => $checks->map(fn (LetterCheck $check) => [
                'id' => $check->id,
                'created_at' => $check->created_at,
                'with_letter' => $check->with_letter,
                'with_cv' => $check->with_cv,
                'feedback' => json_decode($check->feedback, true),
                // De vacature kan inmiddels weg zijn; de feedback blijft
                'vacancy' => $check->vacancy ? [
                    'id' => $check->vacancy->id,
                    'title' => $check->vacancy->title,
                    'company' => $check->vacancy->company->name,
                    'page_url' => SeoUrls::vacancy($check->vacancy),
                ] : null,
            ]),
            'remaining_total' => $this->remainingTotal($request),
            'bundle' => $this->bundle(),
        ];
    }

    /** Hoeveel checks heb je vandaag nog, en wat was je laatste feedback voor deze vacature? */
    public function show(Request $request, Vacancy $vacancy)
    {
        $user = $request->user();
        $last = $user->letterChecks()->where('vacancy_id', $vacancy->id)->latest()->first();

        return ['data' => [
            'remaining_today' => $this->remainingToday($request),
            'remaining_total' => $this->remainingTotal($request),
            'bundle' => $this->bundle(),
            'last' => $last ? ['feedback' => json_decode($last->feedback, true), 'created_at' => $last->created_at] : null,
        ]];
    }

    public function store(Request $request, Vacancy $vacancy, LetterReviewer $reviewer)
    {
        abort_unless(config('services.stagepas.enabled'), 404); // kost AI-geld: alleen als de pas verkocht wordt
        abort_unless($request->user()->hasPass(), 403, 'De brief- en CV-check hoort bij de Stagepas.');
        abort_unless($vacancy->is_active, 404);

        $data = $request->validate([
            'letter' => ['nullable', 'string', 'min:100', 'max:8000', 'required_without:cv'],
            'cv' => ['nullable', 'file', 'mimes:pdf', 'max:5120', 'required_without:letter'],
        ], [
            'letter.required_without' => 'Plak je motivatiebrief of kies je CV (of allebei).',
            'letter.min' => 'Je brief is te kort om iets over te zeggen (minimaal 100 tekens).',
            'cv.mimes' => 'Je CV moet een PDF zijn.',
            'cv.max' => 'Je CV mag maximaal 5 MB zijn.',
        ]);

        if ($this->remainingTotal($request) === 0) {
            return response()->json(['message' => 'Je checks zijn op. Koop er '.config('services.stagepas.bundle_size').' bij om verder te gaan.'], 429);
        }

        if ($this->remainingToday($request) === 0) {
            return response()->json(['message' => 'Je hebt vandaag je check al gedaan. Morgen kan het weer.'], 429);
        }

        // Claude doet er met een CV erbij soms langer over dan PHP's standaard van 30 seconden.
        // Zonder dit breekt PHP het verzoek af, terwijl de check bij Anthropic al betaald is.
        set_time_limit(180);

        try {
            $result = $reviewer->review($vacancy, $data['letter'] ?? null, isset($data['cv']) ? $data['cv']->get() : null);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        // Alleen de feedback bewaren, niet de brief of het CV (die verdwijnen na deze aanvraag)
        $request->user()->letterChecks()->create([
            'vacancy_id' => $vacancy->id,
            'with_letter' => filled($data['letter'] ?? null),
            'with_cv' => isset($data['cv']),
            'feedback' => json_encode($result['feedback'], JSON_UNESCAPED_UNICODE),
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
        ]);

        return response()->json(['data' => [
            'feedback' => $result['feedback'],
            'remaining_today' => $this->remainingToday($request),
            'remaining_total' => $this->remainingTotal($request),
        ]], 201);
    }

    /** Wat je kunt bijkopen als je checks op zijn */
    private function bundle(): array
    {
        return ['size' => config('services.stagepas.bundle_size'), 'price' => config('services.stagepas.bundle_price')];
    }

    /** null = geen maximum per pas (LETTER_CHECKS_PER_PASS=0) */
    private function remainingTotal(Request $request): ?int
    {
        return $request->user()->checksLeft();
    }

    /** null = geen daglimiet (LETTER_CHECKS_PER_DAY=0) */
    private function remainingToday(Request $request): ?int
    {
        if (LetterCheck::perDay() === null) {
            return null;
        }

        $used = $request->user()->letterChecks()->where('created_at', '>=', now()->startOfDay())->count();

        return max(0, LetterCheck::perDay() - $used);
    }
}
