<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Mail\DirectApplicationConfirmation;
use App\Mail\DirectApplicationMail;
use App\Models\Vacancy;
use App\Support\ApplyFields;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * "Direct solliciteren": de student vult het formulier in, het bedrijf krijgt een e-mail.
 */
class DirectApplicationController extends Controller
{
    public function store(Request $request, Vacancy $vacancy)
    {
        $user = $request->user();

        abort_unless($vacancy->acceptsDirectApplications(), 404, 'Bij deze vacature kun je niet direct solliciteren.');
        abort_if($user->isCompanyAccount(), 403, 'Bedrijfsaccounts kunnen niet solliciteren.');

        if ($vacancy->directApplications()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Je hebt al op deze vacature gesolliciteerd.'], 409);
        }

        // Alleen de onderdelen die het bedrijf vraagt, verplicht of optioneel
        $data = $request->validate(ApplyFields::rules($vacancy->apply_fields));

        $fileKeys = collect(ApplyFields::for($vacancy->apply_fields))->where('type', 'file')->pluck('key');
        $files = collect($fileKeys)->filter(fn ($key) => $request->hasFile($key))->mapWithKeys(fn ($key) => [$key => $request->file($key)])->all();
        $answers = collect($data)->except($fileKeys)->all();

        // Meteen versturen: de bijlagen bestaan alleen tijdens dit verzoek en worden niet bewaard
        Mail::to($vacancy->apply_email)->send(new DirectApplicationMail($vacancy, $user, $answers, $files));

        $sent = collect(ApplyFields::for($vacancy->apply_fields))
            ->filter(fn ($field) => isset($files[$field['key']]) || filled($answers[$field['key']] ?? null))
            ->pluck('label')
            ->all();
        Mail::to($user)->send(new DirectApplicationConfirmation($vacancy, $user, $sent));

        $vacancy->directApplications()->create(['user_id' => $user->id, 'sent_to' => $vacancy->apply_email]);

        // In "Mijn stages" op "Gesolliciteerd" zetten
        $user->applications()->updateOrCreate(['vacancy_id' => $vacancy->id], ['status' => ApplicationStatus::Applied]);

        return response()->json(['message' => "Je sollicitatie is verstuurd naar {$vacancy->company->name}. Je krijgt een bevestiging per e-mail."], 201);
    }
}
