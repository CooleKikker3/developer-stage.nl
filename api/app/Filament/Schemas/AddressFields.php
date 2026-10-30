<?php

namespace App\Filament\Schemas;

use App\Services\AddressLookup;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * Velden van een vestiging, gedeeld door het beheerpaneel en het bedrijfsportaal.
 * Alleen straat + huisnummer en postcode invullen: plaats en coördinaten zoekt
 * AddressLookup op (zie ook Address::booted), en het adres moet echt bestaan.
 */
class AddressFields
{
    public static function schema(): array
    {
        return [
            TextInput::make('name')->label('Naam (bijv. Hoofdvestiging)')->columnSpanFull(),
            TextInput::make('address_line_1')
                ->label('Straat en huisnummer')
                ->placeholder('bijv. Waalkade 12a')
                ->required()
                ->live(onBlur: true),
            TextInput::make('zip_code')
                ->label('Postcode')
                ->placeholder('bijv. 6511 XP')
                ->required()
                ->live(onBlur: true)
                ->regex('/^\s*[1-9]\d{3}\s*[a-zA-Z]{2}\s*$/')
                ->validationMessages(['regex' => 'Vul een Nederlandse postcode in, zoals 6511 XP.'])
                ->rule(fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get) {
                    if (AddressLookup::normalizeZip($value) && ! self::lookup($get)) {
                        $fail('We kunnen dit adres niet vinden. Klopt het huisnummer bij deze postcode?');
                    }
                }),
            TextInput::make('address_line_2')
                ->label('Extra adresregel (optioneel)')
                ->placeholder('bijv. 3e verdieping'),
            TextEntry::make('location')
                ->label('Op de kaart')
                ->state(fn (Get $get) => match (self::status($get)) {
                    'empty' => 'Vul straat, huisnummer en postcode in.',
                    'missing' => 'Adres niet gevonden',
                    'other_street' => 'Bij deze postcode en dit huisnummer hoort: '.self::lookup($get)['label'].'. Dat adres slaan we op.',
                    default => self::lookup($get)['label'],
                })
                ->icon(fn (Get $get) => match (self::status($get)) {
                    'empty' => Heroicon::OutlinedMapPin,
                    'found' => Heroicon::OutlinedCheckCircle,
                    default => Heroicon::OutlinedExclamationTriangle,
                })
                ->color(fn (Get $get) => match (self::status($get)) {
                    'empty' => 'gray',
                    'found' => 'success',
                    'other_street' => 'warning',
                    default => 'danger',
                }),
        ];
    }

    /** empty | missing | other_street (straat getypt ≠ straat in de BAG) | found */
    private static function status(Get $get): string
    {
        if (! $get('address_line_1') || ! $get('zip_code')) {
            return 'empty';
        }

        $found = self::lookup($get);
        if (! $found) {
            return 'missing';
        }

        // Alleen letters vergelijken: "Burg. Weertsstraat 3" mag, een andere straat niet
        $street = fn (string $line) => preg_replace('/[^a-z]/', '', strtolower(preg_replace('/\d.*$/', '', $line)));
        $typed = $street($get('address_line_1'));
        $real = $street($found['address_line_1']);
        similar_text($typed, $real, $percent);

        return $typed === '' || str_contains($real, $typed) || $percent >= 75 ? 'found' : 'other_street';
    }

    private static function lookup(Get $get): ?array
    {
        return app(AddressLookup::class)->find($get('zip_code'), $get('address_line_1'));
    }
}
