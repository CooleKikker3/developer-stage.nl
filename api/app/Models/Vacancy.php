<?php

namespace App\Models;

use App\Enums\ReportStatus;
use App\Enums\VacancyType;
use App\Enums\WorkMode;
use App\Services\LinkChecker;
use Database\Factories\VacancyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'title', 'description', 'type', 'url', 'is_active', 'places', 'work_mode',
    'direct_apply', 'apply_email', 'apply_fields',
    'allowance', 'start_periods', 'apply_deadline',
])]
class Vacancy extends Model
{
    /** @use HasFactory<VacancyFactory> */
    use HasFactory;

    // Verwijderen = bewaren als "eerdere vacature" bij het bedrijf
    use SoftDeletes;

    public const START_PERIODS = [
        'september' => 'September',
        'februari' => 'Februari',
    ];

    /**
     * Keurmerk "handmatig gecontroleerd":
     * goud tot GOLD_DAYS na de controle, daarna zilver tot SILVER_DAYS, daarna geen keurmerk.
     */
    public const GOLD_DAYS = 14;

    public const SILVER_DAYS = 30;

    protected static function booted(): void
    {
        // Nieuwe link? Dan geldt het keurmerk (en de automatische check) niet meer:
        // het team heeft deze link nog niet gezien.
        static::updating(function (Vacancy $vacancy) {
            if ($vacancy->isDirty('url')) {
                $vacancy->forceFill([
                    'verified_at' => null,
                    'verified_by' => null,
                    'link_checked_at' => null,
                    'link_status' => null,
                    'link_detail' => null,
                ]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'type' => VacancyType::class,
            'is_active' => 'boolean',
            'direct_apply' => 'boolean',
            'apply_fields' => 'array',
            'verified_at' => 'datetime',
            'link_checked_at' => 'datetime',
            'work_mode' => WorkMode::class,
            'places' => 'integer',
            'allowance' => 'integer',
            'start_periods' => 'array',
            'apply_deadline' => 'date',
        ];
    }

    /**
     * Alleen actieve vacatures: Vacancy::active()->get()
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Volgorde voor de handmatige controle (alleen actieve vacatures):
     * 1. gemeld door gebruikers als "bestaat niet meer"
     * 2. de automatische linkcheck vond een kapotte link of een doorverwijzing
     * 3. nooit gecontroleerd
     * 4. het langst geleden gecontroleerd
     */
    #[Scope]
    protected function verificationQueue(Builder $query): void
    {
        $query->active()
            ->withCount(['reports as gone_reports_count' => fn (Builder $query) => $query->goneReports()])
            ->orderByDesc('gone_reports_count')
            ->orderByRaw("case when link_status in ('broken', 'redirected') then 0 else 1 end")
            ->orderByRaw('verified_at is not null')
            ->orderBy('verified_at')
            ->orderBy('id');
    }

    /**
     * Heeft (nog) geen gouden keurmerk: nooit gecontroleerd, of langer geleden dan GOLD_DAYS.
     */
    #[Scope]
    protected function needsVerification(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('verified_at')
            ->orWhere('verified_at', '<', now()->subDays(self::GOLD_DAYS)));
    }

    /**
     * 'gold', 'silver' of null (geen geldig keurmerk).
     */
    public function verificationLevel(): ?string
    {
        return match (true) {
            $this->verified_at === null => null,
            $this->verified_at->gt(now()->subDays(self::GOLD_DAYS)) => 'gold',
            $this->verified_at->gt(now()->subDays(self::SILVER_DAYS)) => 'silver',
            default => null,
        };
    }

    /**
     * Heeft de vacature een geldig keurmerk (goud of zilver)?
     */
    public function isVerified(): bool
    {
        return $this->verificationLevel() !== null;
    }

    /**
     * Gecontroleerd: de vacature staat nog online.
     */
    public function markAsVerified(User $user): void
    {
        $this->forceFill(['verified_at' => now(), 'verified_by' => $user->id])->save();

        // Meldingen "bestaat niet meer" klopten dus niet
        $this->reports()->goneReports()->get()->each->handle(ReportStatus::Dismissed, $user);
    }

    /**
     * Gecontroleerd: de vacature bestaat niet meer, dus van de kaart halen.
     */
    public function markAsGone(User $user): void
    {
        $this->forceFill(['is_active' => false, 'verified_at' => now(), 'verified_by' => $user->id])->save();

        // Meldingen "bestaat niet meer" klopten: afgehandeld
        $this->reports()->goneReports()->get()->each->handle(ReportStatus::Resolved, $user);
    }

    public function linkLooksWrong(): bool
    {
        return in_array($this->link_status, [LinkChecker::BROKEN, LinkChecker::REDIRECTED]);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function addresses(): BelongsToMany
    {
        return $this->belongsToMany(Address::class);
    }

    /** Opleidingsniveaus, in vaste volgorde (MBO 2 ... WO Master) */
    public function levels(): BelongsToMany
    {
        return $this->belongsToMany(EducationLevel::class)->orderBy('sort_order');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /** Kan een student hier via onze site solliciteren? */
    public function acceptsDirectApplications(): bool
    {
        return $this->is_active && $this->direct_apply && filled($this->apply_email);
    }

    public function directApplications(): HasMany
    {
        return $this->hasMany(DirectApplication::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** Meldingen van gebruikers */
    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }
}
