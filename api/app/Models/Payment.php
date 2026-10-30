<?php

namespace App\Models;

use App\Mail\PurchaseConfirmation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Mail;

/**
 * Betaling via Mollie (of een demo-betaling zonder Mollie-sleutel, lokaal):
 * de Stagepas (product "pass") of een bundel extra checks (product "checks").
 */
#[Fillable(['product', 'checks', 'mollie_id', 'status', 'amount_cents', 'paid_at', 'withdrawal_waived_at'])]
class Payment extends Model
{
    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'withdrawal_waived_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Betaald? Dan krijgt de gebruiker de pas of de extra checks. Maar één keer, ook als Mollie
     * de webhook vaker stuurt: alleen bij de overgang naar "paid".
     */
    public function markAsPaid(): void
    {
        if ($this->status === 'paid') {
            return;
        }

        $this->update(['status' => 'paid', 'paid_at' => $this->paid_at ?? now()]);

        if ($this->product === 'checks') {
            $this->user->increment('extra_checks', $this->checks);
        } elseif ($this->user->pass_purchased_at === null) {
            $this->user->forceFill(['pass_purchased_at' => now()])->save();
        }

        // Bewijs van aankoop voor de student
        Mail::to($this->user)->send(new PurchaseConfirmation($this->refresh()));
    }
}
