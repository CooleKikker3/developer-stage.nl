<?php

namespace App\Models;

use App\Services\AddressLookup;
use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

#[Fillable(['name', 'address_line_1', 'address_line_2', 'zip_code', 'city', 'latitude', 'longitude'])]
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory;

    /**
     * Coördinaten en plaats automatisch invullen als het adres verandert. Wie zelf
     * coördinaten meegeeft (seeders, imports) houdt die.
     */
    protected static function booted(): void
    {
        static::saving(function (Address $address) {
            $moved = $address->isDirty(['address_line_1', 'zip_code']) && ! $address->isDirty(['latitude', 'longitude']);
            if (! $moved && $address->latitude !== null) {
                return;
            }

            if ($found = app(AddressLookup::class)->find($address->zip_code, $address->address_line_1)) {
                $address->fill(Arr::except($found, 'label'));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /**
     * Korte naam voor in keuzelijsten, bijv. "Hoofdvestiging (Utrecht)".
     */
    public function label(): string
    {
        return ($this->name ?: $this->address_line_1)." ({$this->city})";
    }

    /**
     * Adressen die niet kunnen kloppen: geen Nederlandse postcode of geen huisnummer.
     * (Oudere adressen, van vóór de automatische controle.)
     */
    public function looksWrong(): bool
    {
        return ! AddressLookup::normalizeZip($this->zip_code) || ! AddressLookup::houseNumber($this->address_line_1);
    }

    /** @return Collection<int, int> id's van bedrijven met minstens één verdacht adres */
    public static function companiesWithWrongAddresses(): Collection
    {
        return self::all()->filter->looksWrong()->pluck('company_id')->unique()->values();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function vacancies(): BelongsToMany
    {
        return $this->belongsToMany(Vacancy::class);
    }
}
