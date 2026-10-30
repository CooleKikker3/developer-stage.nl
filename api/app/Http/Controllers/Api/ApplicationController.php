<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ApplicationResource;
use App\Models\Vacancy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "Mijn stages": bewaarde vacatures en sollicitatiestatus van de ingelogde student.
 */
class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        return ApplicationResource::collection(
            $request->user()->applications()->with('vacancy.company')->latest('updated_at')->get()
        );
    }

    /**
     * Bewaren of status/notities bijwerken. Er is altijd hooguit één rij
     * per student per vacature, dus dit maakt hem aan of werkt hem bij.
     */
    public function update(Request $request, Vacancy $vacancy)
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::enum(ApplicationStatus::class)],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        $application = $request->user()->applications()->updateOrCreate(
            ['vacancy_id' => $vacancy->id],
            $data,
        );

        return new ApplicationResource($application->refresh()->load('vacancy.company'));
    }

    public function destroy(Request $request, Vacancy $vacancy)
    {
        $request->user()->applications()->where('vacancy_id', $vacancy->id)->delete();

        return response()->noContent();
    }
}
