<?php

namespace App\Models;

use Database\Factories\DirectApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Een sollicitatie via "direct solliciteren". Alleen wie/wanneer/waarheen;
 * de inhoud (CV, motivatie) staat alleen in de e-mail aan het bedrijf.
 */
#[Fillable(['user_id', 'sent_to'])]
class DirectApplication extends Model
{
    /** @use HasFactory<DirectApplicationFactory> */
    use HasFactory;

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
