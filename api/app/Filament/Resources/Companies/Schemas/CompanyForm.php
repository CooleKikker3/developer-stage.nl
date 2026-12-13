<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Enums\CompanyType;
use App\Filament\Schemas\AddressFields;
use App\Filament\Schemas\DuplicateWarning;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Bedrijfsgegevens (tabblad "Profiel"). Vacatures en contactpersonen hebben een eigen tabblad.
 * Wordt gebruikt in het beheerpaneel én in het bedrijfsportaal.
 */
class CompanyForm
{
    /**
     * @param  bool  $forCompany  true in het bedrijfsportaal: slug en KvK-nummer kan het bedrijf niet wijzigen
     */
    public static function configure(Schema $schema, bool $forCompany = false): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // Staat dit bedrijf er al in? (alleen beheer)
                DuplicateWarning::callout()->hidden($forCompany),
                DuplicateWarning::confirmation()->hidden($forCompany),

                Section::make('Bedrijf')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label('Naam')->required()->maxLength(255)->live(onBlur: true),
                        TextInput::make('slug')
                            ->label('Slug (voor deelbare link)')
                            ->helperText('Laat leeg om automatisch uit de naam te maken.')
                            ->unique(ignoreRecord: true)
                            ->alphaDash()
                            ->hidden($forCompany),
                        TextInput::make('kvk_number')
                            ->label('KvK-nummer')
                            ->length(8)
                            ->numeric()
                            ->live(onBlur: true)
                            ->hidden($forCompany),
                        Select::make('company_type')
                            ->label('Soort bedrijf')
                            ->options(collect(CompanyType::cases())->mapWithKeys(fn (CompanyType $type) => [$type->value => $type->label()]))
                            ->helperText('Softwarebedrijf: software is het product. Bedrijf met IT-afdeling: bijv. een bank, webshop of gemeente met eigen developers.')
                            ->required(),
                        // Alleen beheer: controleer het zelf op stagemarkt.nl
                        Checkbox::make('recognized_training_company')
                            ->label('Erkend leerbedrijf (SBB)')
                            ->helperText('Controleer op stagemarkt.nl. Belangrijk voor mbo-studenten.')
                            ->hidden($forCompany),
                        Textarea::make('description')->label('Beschrijving')->rows(4)->columnSpanFull(),
                    ]),

                Section::make('Vestigingen')
                    ->description('Elke vestiging is een stip op de kaart. Straat, huisnummer en postcode zijn genoeg: de plaats en de plek op de kaart zoeken we zelf op.')
                    ->collapsible()
                    ->schema([
                        Repeater::make('addresses')
                            ->hiddenLabel()
                            ->relationship()
                            ->columns(2)
                            ->minItems(1)
                            ->default([['name' => 'Hoofdvestiging']]) // eerste vestiging heet standaard zo
                            ->addActionLabel('Vestiging toevoegen')
                            // "Hoofdvestiging (Utrecht)", maar niet "Kantoor Utrecht (Utrecht)"
                            ->itemLabel(fn (array $state) => collect([$state['name'] ?? null, $state['city'] ?? null])
                                ->filter()->unique()
                                ->reject(fn ($city, $key) => $key === 1 && str_contains($state['name'] ?? '', $city))
                                ->pipe(fn ($parts) => $parts->count() === 2 ? "{$parts[0]} ({$parts[1]})" : $parts->first()))
                            ->schema(AddressFields::schema()),
                    ]),

                Section::make('Algemene contactgegevens')
                    ->columns(2)
                    ->collapsible()
                    ->schema([
                        TextInput::make('phone_1')->label('Telefoon')->tel()->live(onBlur: true),
                        TextInput::make('phone_2')->label('Telefoon 2')->tel(),
                        TextInput::make('email')->label('E-mail')->email()->live(onBlur: true),
                        TextInput::make('website')->url()->live(onBlur: true),
                        TextInput::make('careers_url')
                            ->label('Werken-bij-pagina')
                            ->url()
                            ->live(onBlur: true)
                            ->helperText('Alleen voor het beheer: snel kijken of er nieuwe vacatures zijn.')
                            ->hidden($forCompany),
                        TextInput::make('linkedin')->label('LinkedIn')->url(),
                        TextInput::make('instagram')->url(),
                        TextInput::make('facebook')->url(),
                    ]),

            ]);
    }
}
