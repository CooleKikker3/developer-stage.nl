<?php

namespace App\Filament\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;

/**
 * Velden van een contactpersoon, gedeeld door de bedrijfspagina (beheer en bedrijfsportaal),
 * "Bedrijf snel toevoegen" en "Bedrijven verzamelen".
 */
class ContactPersonFields
{
    public static function schema(): array
    {
        return [
            TextInput::make('name')->label('Naam')->required()->maxLength(255),
            TextInput::make('job_title')
                ->label('Functie')
                ->placeholder('bijv. Stagebegeleider, Recruiter, Teamlead')
                ->helperText('Zo weten studenten bij wie ze moeten zijn.')
                ->maxLength(100),
            TextInput::make('email')->label('E-mail')->email()->maxLength(255),
            TextInput::make('phone')->label('Telefoon')->tel()->maxLength(50),
        ];
    }

    /** Lijst met contactpersonen bij een nieuw bedrijf (optioneel) */
    public static function repeater(): Repeater
    {
        return Repeater::make('contactPersons')
            ->hiddenLabel()
            ->columns(2)
            ->defaultItems(0)
            ->addActionLabel('Contactpersoon toevoegen')
            ->itemLabel(fn (array $state) => $state['name'] ?? null)
            ->schema(self::schema());
    }
}
