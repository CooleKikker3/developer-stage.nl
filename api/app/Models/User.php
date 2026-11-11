<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
// MustVerifyEmail: studenten en bedrijven bevestigen hun e-mailadres; beheerders gebruiken tweestapsverificatie
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable;

    protected $attributes = [
        'is_admin' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'pass_purchased_at' => 'datetime',
            'extra_checks' => 'integer',
        ];
    }

    /**
     * /admin: alleen beheerders (docenten / stagecoördinatoren).
     * /bedrijf: iedereen mag inloggen om een bedrijf te claimen; wat je daar ziet,
     * hangt af van of je claim is goedgekeurd (company_id).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->is_admin,
            'company' => true,
            default => false,
        };
    }

    /**
     * Heeft deze gebruiker de Stagepas? Beheerders altijd (om alles te kunnen controleren), en iedereen
     * zolang de Stagepas niet verkocht wordt (STAGEPAS_ENABLED=false).
     * pass_purchased_at staat bewust niet in $fillable: alleen een betaalde betaling zet hem.
     */
    public function hasPass(): bool
    {
        return ! config('services.stagepas.enabled') || $this->is_admin || $this->pass_purchased_at !== null;
    }

    /**
     * Hoeveel brief- en CV-checks deze gebruiker nog heeft: die van de pas plus de bijgekochte,
     * min wat al gebruikt is. null = geen maximum (LETTER_CHECKS_PER_PASS=0).
     */
    public function checksLeft(): ?int
    {
        if (LetterCheck::perPass() === null) {
            return null;
        }

        return max(0, LetterCheck::perPass() + $this->extra_checks - $this->letterChecks()->count());
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function letterChecks(): HasMany
    {
        return $this->hasMany(LetterCheck::class);
    }

    public function vacancyAlerts(): HasMany
    {
        return $this->hasMany(VacancyAlert::class);
    }

    /** Is dit een (goedgekeurd) bedrijfsaccount? */
    public function isCompanyAccount(): bool
    {
        return $this->company_id !== null;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function companyClaims(): HasMany
    {
        return $this->hasMany(CompanyClaim::class);
    }

    public function vacancySubmissions(): HasMany
    {
        return $this->hasMany(VacancySubmission::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
