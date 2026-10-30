<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Feedback op een motivatiebrief en/of CV voor één vacature. De brief en het CV zelf bewaren we niet.
 */
#[Fillable(['vacancy_id', 'with_letter', 'with_cv', 'feedback', 'input_tokens', 'output_tokens'])]
class LetterCheck extends Model
{
    /** Hoeveel checks per dag (LETTER_CHECKS_PER_DAY), of null als er geen limiet is */
    public static function perDay(): ?int
    {
        $limit = config('services.anthropic.checks_per_day');

        return $limit > 0 ? $limit : null;
    }

    /** Hoeveel checks in totaal per Stagepas (LETTER_CHECKS_PER_PASS), of null als er geen maximum is */
    public static function perPass(): ?int
    {
        $limit = config('services.anthropic.checks_per_pass');

        return $limit > 0 ? $limit : null;
    }

    protected function casts(): array
    {
        return [
            'with_letter' => 'boolean',
            'with_cv' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }
}
