<?php

namespace App\Models;

use App\Enums\CompanyType;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

#[Fillable([
    'slug', 'name', 'description', 'company_type', 'recognized_training_company', 'kvk_number',
    'phone_1', 'phone_2', 'email', 'website', 'careers_url', 'linkedin', 'instagram', 'facebook',
])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'claimed_at' => 'datetime',
            'company_type' => CompanyType::class,
            'recognized_training_company' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Slug automatisch uit de naam maken, zodat deelbare links (/bedrijven/...) altijd werken
        static::creating(function (Company $company) {
            $company->slug ??= Str::slug($company->name);
        });
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function contactPersons(): HasMany
    {
        return $this->hasMany(ContactPerson::class);
    }

    public function vacancies(): HasMany
    {
        return $this->hasMany(Vacancy::class);
    }

    /** Eerdere vacatures: van de kaart gehaald (inactief) of verwijderd, nieuwste eerst */
    public function pastVacancies(): HasMany
    {
        return $this->hasMany(Vacancy::class)
            ->withTrashed()
            ->where(fn ($query) => $query->where('is_active', false)->orWhereNotNull('deleted_at'))
            ->latest();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Bedrijfsaccounts die dit bedrijf beheren */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(CompanyClaim::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(CompanyInvitation::class);
    }

    public function isClaimed(): bool
    {
        return $this->claimed_at !== null;
    }

    /** Meldingen van gebruikers */
    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }
}
