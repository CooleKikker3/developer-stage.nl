<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use Database\Factories\CompanyClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Verzoek van een bedrijfsaccount om een bedrijf te beheren. Hoort het (bevestigde) e-mailadres
 * bij de website van het bedrijf, dan keuren we meteen goed; anders kijkt een beheerder ernaar.
 */
#[Fillable(['company_id', 'company_name', 'website', 'job_title', 'message'])]
class CompanyClaim extends Model
{
    /** @use HasFactory<CompanyClaimFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => ClaimStatus::class,
            'email_domain_matches' => 'boolean',
            'handled_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', ClaimStatus::Pending);
    }

    /**
     * Goedkeuren: de gebruiker gaat het bedrijf beheren.
     * Bestond het bedrijf nog niet, dan wordt het nu aangemaakt.
     */
    public function approve(?User $admin = null): Company
    {
        return DB::transaction(function () use ($admin) {
            $company = $this->company ?? Company::create(['name' => $this->company_name, 'website' => $this->website]);
            $company->forceFill(['claimed_at' => now()])->save();

            $this->user->forceFill(['company_id' => $company->id])->save();
            $this->forceFill([
                'company_id' => $company->id,
                'status' => ClaimStatus::Approved,
                'handled_by' => $admin?->id, // null = automatisch goedgekeurd (e-maildomein)
                'handled_at' => now(),
            ])->save();

            return $company;
        });
    }

    public function reject(User $admin): void
    {
        $this->forceFill(['status' => ClaimStatus::Rejected, 'handled_by' => $admin->id, 'handled_at' => now()])->save();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
