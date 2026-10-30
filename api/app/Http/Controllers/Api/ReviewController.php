<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Stage-ervaringen van studenten over een bedrijf.
 */
class ReviewController extends Controller
{
    /**
     * Reviews lezen. Sterren, titel en datum ziet iedereen; de tekst en de reactie van het bedrijf
     * alleen met de Stagepas (gate 'read-full-reviews' in AppServiceProvider). Je eigen review altijd.
     */
    public function index(Request $request, Company $company)
    {
        // Ook zonder auth-middleware weten wie er (eventueel) is ingelogd
        $user = $request->user('sanctum');
        $full = Gate::forUser($user)->allows('read-full-reviews');

        $reviews = $company->reviews()->latest()->get();

        // Reviews zijn anoniem: de naam van de schrijver gaat nooit mee naar buiten.
        // Alleen beheerders zien hem in het beheerpaneel.
        return [
            'data' => $reviews->map(function (Review $review) use ($user, $full) {
                $mine = $user?->id === $review->user_id;
                $visible = $full || $mine;

                return [
                    'id' => $review->id,
                    'rating' => $review->rating,
                    'title' => $review->title,
                    'body' => $visible ? $review->body : null,
                    'created_at' => $review->created_at,
                    'is_mine' => $mine,
                    'locked' => ! $visible,
                    // Reactie van het bedrijf (via het bedrijfsportaal)
                    'company_response' => $visible ? $review->company_response : null,
                    'has_company_response' => filled($review->company_response),
                    'responded_at' => $review->responded_at,
                ];
            }),
        ];
    }

    /**
     * Eigen review schrijven of aanpassen (één per student per bedrijf).
     */
    public function update(Request $request, Company $company)
    {
        // Bedrijven mogen geen reviews schrijven (ook niet over een ander bedrijf)
        abort_if($request->user()->isCompanyAccount(), 403, 'Bedrijfsaccounts kunnen geen reviews schrijven.');

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'min:20', 'max:3000'],
        ]);

        $review = $request->user()->reviews()->updateOrCreate(
            ['company_id' => $company->id],
            $data,
        );

        return response()->json(['data' => $review->only(['id', 'rating', 'title', 'body'])], $review->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request, Company $company)
    {
        $request->user()->reviews()->where('company_id', $company->id)->delete();

        return response()->noContent();
    }
}
