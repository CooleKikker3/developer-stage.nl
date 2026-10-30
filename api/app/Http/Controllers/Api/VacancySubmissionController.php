<?php

namespace App\Http\Controllers\Api;

use App\Enums\VacancyType;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "Ik heb een stage gevonden": een gebruiker stuurt een vacature in.
 * Een beheerder controleert hem en zet hem op de kaart (zie VacancySubmissionResource).
 */
class VacancySubmissionController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'company_name' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(VacancyType::class)],
            'description' => ['nullable', 'string', 'max:5000'],
            // Een link óf een bestand, zodat het team de vacature kan controleren
            'url' => ['nullable', 'required_without:file', 'url', 'max:255'],
            'file' => ['nullable', 'required_without:url', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
        ], [
            'url.required_without' => 'Vul een link in of upload de vacature.',
            'file.required_without' => 'Vul een link in of upload de vacature.',
        ]);

        $submission = $request->user()->vacancySubmissions()->make(collect($data)->except('file')->all());

        if ($request->hasFile('file')) {
            // Privé-schijf (storage/app/private): niet publiek te openen
            $submission->forceFill([
                'file_path' => $request->file('file')->store('submissions', 'local'),
                'file_name' => $request->file('file')->getClientOriginalName(),
            ]);
        }

        $submission->save();

        return response()->json([
            'message' => 'Bedankt! Ons team controleert de vacature en zet hem daarna op de kaart.',
        ], 201);
    }
}
