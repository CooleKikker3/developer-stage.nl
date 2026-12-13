<?php

namespace App\Http\Controllers\Api;

use App\Enums\CompanyType;
use App\Http\Controllers\Controller;
use App\Models\VacancyAlert;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Stage-alerts (Stagepas): filters van de kaart opslaan, elke ochtend een mail bij nieuwe vacatures.
 */
class AlertController extends Controller
{
    public function index(Request $request)
    {
        return ['data' => $request->user()->vacancyAlerts()->latest()->get()->map($this->present(...))];
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasPass(), 403, 'Stage-alerts horen bij de Stagepas.');

        if ($user->vacancyAlerts()->count() >= VacancyAlert::MAX_PER_USER) {
            return response()->json(['message' => 'Je hebt al '.VacancyAlert::MAX_PER_USER.' alerts. Verwijder er eerst een.'], 422);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'query' => ['nullable', 'string', 'max:100'],
            'filters' => ['required', 'array'],
            'filters.tags' => ['array'],
            'filters.tags.*' => ['string', 'max:60'],
            'filters.types' => ['array'],
            'filters.types.*' => [Rule::in(['graduation', 'work_placement'])],
            'filters.levels' => ['array'],
            'filters.levels.*' => ['string', 'max:60'],
            'filters.periods' => ['array'],
            'filters.periods.*' => ['string', 'max:30'],
            'filters.workModes' => ['array'],
            'filters.workModes.*' => ['string', 'max:30'],
            'filters.companyTypes' => ['array'],
            'filters.companyTypes.*' => [Rule::enum(CompanyType::class)],
            'filters.recognizedOnly' => ['boolean'],
            'filters.minAllowance' => ['integer', 'min:0', 'max:5000'],
            'filters.verification' => ['nullable', Rule::in(['', 'silver', 'gold'])],
        ]);

        // Alleen de filters die een alert kan gebruiken (reistijd hangt af van een vertrekpunt)
        $filters = collect($data['filters'])->only(['tags', 'types', 'levels', 'periods', 'workModes', 'companyTypes', 'recognizedOnly', 'minAllowance', 'verification'])->all();

        $alert = $user->vacancyAlerts()->create([
            'name' => $data['name'],
            'query' => $data['query'] ?? null,
            'filters' => $filters,
        ]);

        return response()->json(['data' => $this->present($alert)], 201);
    }

    public function destroy(Request $request, VacancyAlert $alert)
    {
        abort_unless($alert->user_id === $request->user()->id, 404);
        $alert->delete();

        return response()->noContent();
    }

    /** Afmeldlink uit de mail (ondertekend, werkt zonder inloggen) */
    public function unsubscribe(VacancyAlert $alert)
    {
        $alert->delete();

        return redirect()->away(config('app.web_url').'/?alert=afgemeld');
    }

    private function present(VacancyAlert $alert): array
    {
        return [
            'id' => $alert->id,
            'name' => $alert->name,
            'summary' => $alert->summary(),
            'query' => $alert->query,
            'filters' => $alert->filters,
            'last_sent_at' => $alert->last_sent_at,
        ];
    }
}
