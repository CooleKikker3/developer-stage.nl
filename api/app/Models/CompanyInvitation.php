<?php

namespace App\Models;

use App\Notifications\CompanyInvitationNotification;
use Database\Factories\CompanyInvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Uitnodiging voor een collega om het bedrijf mee te beheren.
 * In de database staat alleen een hash van de code; de code zelf staat alleen in de e-mail.
 */
class CompanyInvitation extends Model
{
    /** @use HasFactory<CompanyInvitationFactory> */
    use HasFactory;

    public const VALID_DAYS = 7;

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * Collega uitnodigen (of opnieuw uitnodigen: dan krijgt de bestaande uitnodiging een nieuwe link).
     */
    public static function send(Company $company, string $email, User $inviter): self
    {
        $code = Str::random(48);

        $invitation = $company->invitations()->pending()->where('email', $email)->first() ?? new self;
        $invitation->forceFill([
            'company_id' => $company->id,
            'invited_by' => $inviter->id,
            'email' => Str::lower($email),
            'token' => hash('sha256', $code),
            'expires_at' => now()->addDays(self::VALID_DAYS),
        ])->save();

        Notification::route('mail', $invitation->email)
            ->notify(new CompanyInvitationNotification($invitation, $code));

        return $invitation;
    }

    public static function findByCode(string $code): ?self
    {
        return self::where('token', hash('sha256', $code))->first();
    }

    /** Nog niet geaccepteerd en niet verlopen */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('accepted_at')->where('expires_at', '>', now());
    }

    public function isUsable(): bool
    {
        return $this->accepted_at === null && $this->expires_at->isFuture();
    }

    public function isFor(User $user): bool
    {
        return Str::lower($user->email) === $this->email;
    }

    public function accept(User $user): void
    {
        $user->forceFill(['company_id' => $this->company_id])->save();
        $this->forceFill(['accepted_at' => now()])->save();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
