<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use App\Enums\VacancyType;
use Database\Factories\VacancySubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Een vacature die een gebruiker heeft ingestuurd ("ik heb een stage gevonden").
 * Status gebruikt dezelfde waarden als een bedrijfsclaim: in behandeling, goedgekeurd, afgewezen.
 */
#[Fillable(['company_id', 'company_name', 'title', 'city', 'type', 'url', 'description'])]
class VacancySubmission extends Model
{
    /** @use HasFactory<VacancySubmissionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => VacancyType::class,
            'status' => ClaimStatus::class,
            'handled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Upload opruimen als de inzending wordt verwijderd
        static::deleted(function (VacancySubmission $submission) {
            if ($submission->file_path) {
                Storage::disk('local')->delete($submission->file_path);
            }
        });
    }

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', ClaimStatus::Pending);
    }

    /** Tijdelijke link (10 minuten) naar de upload, alleen voor in het beheerpaneel */
    public function fileUrl(): ?string
    {
        return $this->file_path
            ? Storage::disk('local')->temporaryUrl($this->file_path, now()->addMinutes(10))
            : null;
    }

    /**
     * Goedkeuren: maak de vacature aan (en zo nodig het bedrijf) en zet hem op de kaart.
     * De beheerder heeft hem net zelf bekeken, dus hij krijgt meteen het keurmerk.
     *
     * @param  array  $data  uit het goedkeur-formulier in het beheerpaneel
     * @param  array{latitude: float, longitude: float}|null  $location  coördinaten bij een nieuw bedrijf
     */
    public function approve(array $data, User $admin, ?array $location = null): Vacancy
    {
        return DB::transaction(function () use ($data, $admin, $location) {
            if (! empty($data['company_id'])) {
                $company = Company::findOrFail($data['company_id']);
            } else {
                $company = Company::create(['name' => $data['new_company_name'], 'website' => $data['website'] ?? null]);
                $company->addresses()->create([
                    'name' => 'Hoofdvestiging',
                    'address_line_1' => $data['address_line_1'],
                    'city' => $data['city'],
                    'latitude' => $location['latitude'],
                    'longitude' => $location['longitude'],
                ]);
            }

            $vacancy = $company->vacancies()->create([
                'title' => $data['title'],
                'type' => $data['type'],
                'url' => $data['url'] ?? null,
                'description' => $data['description'] ?? null,
                'places' => $data['places'] ?? 1,
                'work_mode' => $data['work_mode'],
                'is_active' => true,
            ]);

            // Alle vestigingen; de beheerder kan dit daarna bij het bedrijf verfijnen
            $vacancy->addresses()->sync($company->addresses()->pluck('id'));
            $vacancy->markAsVerified($admin);

            $this->markHandled(ClaimStatus::Approved, $admin, $vacancy);

            return $vacancy;
        });
    }

    public function markHandled(ClaimStatus $status, User $admin, ?Vacancy $vacancy = null): void
    {
        $this->forceFill([
            'status' => $status,
            'vacancy_id' => $vacancy?->id,
            'handled_by' => $admin->id,
            'handled_at' => now(),
        ])->save();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }
}
