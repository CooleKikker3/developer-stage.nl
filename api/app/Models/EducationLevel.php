<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * Opleidingsniveau, bijv. "MBO 4" of "HBO Bachelor". Beheerbaar in het beheerpaneel.
 */
#[Fillable(['name', 'slug', 'sort_order'])]
class EducationLevel extends Model
{
    protected static function booted(): void
    {
        static::creating(function (EducationLevel $level) {
            $level->slug ??= Str::slug($level->name);
            // Nieuwe niveaus achteraan
            $level->sort_order ??= (int) static::max('sort_order') + 1;
        });
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function vacancies(): BelongsToMany
    {
        return $this->belongsToMany(Vacancy::class);
    }
}
