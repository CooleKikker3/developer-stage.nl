<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompanyResource;
use App\Models\Company;

class CompanyController extends Controller
{
    /**
     * Alle bedrijven (ook zonder vacatures), met alleen hun actieve vacatures. De kaart toont standaard
     * alleen bedrijven met vacatures; "Alle bedrijven" is een filter in de frontend.
     *
     * Alles in één keer: de kaart heeft ze allemaal nodig om te clusteren,
     * en filteren gebeurt in de frontend. Bij duizenden vacatures wordt het tijd
     * om op de server te filteren.
     */
    public function index()
    {
        $companies = Company::query()
            ->with([
                'addresses',
                'contactPersons',
                'vacancies' => fn ($query) => $query->active()->with(['tags', 'levels', 'addresses:id'])->orderBy('title'),
                'pastVacancies:id,company_id,title,type,created_at',
            ])
            // Ook inactieve en verwijderde vacatures tellen mee: het gaat om hoeveel stages het bedrijf aanbiedt
            ->withCount(['vacancies as vacancies_last_year' => fn ($query) => $query->withTrashed()->where('created_at', '>=', now()->subYear())])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderBy('name')
            ->get();

        return CompanyResource::collection($companies);
    }
}
