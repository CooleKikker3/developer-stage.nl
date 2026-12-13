<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Enums\CompanyType;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Schemas\AddressFields;
use App\Filament\Schemas\ContactPersonFields;
use App\Filament\Schemas\DuplicateWarning;
use App\Filament\Schemas\QuickVacancies;
use App\Filament\Schemas\VacancyForm;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\HasWizard;
use Filament\Schemas\Components\Wizard\Step;

/**
 * Snel het ene na het andere bedrijf toevoegen, in stappen.
 * Na opslaan begint de wizard meteen opnieuw voor het volgende bedrijf.
 */
class QuickAddCompany extends CreateRecord
{
    use HasWizard;

    protected static string $resource = CompanyResource::class;

    protected static ?string $title = 'Bedrijf snel toevoegen';

    protected static bool $canCreateAnother = false;

    protected function getSteps(): array
    {
        return [
            Step::make('Bedrijf')
                ->columns(2)
                ->schema([
                    DuplicateWarning::callout(),
                    TextInput::make('name')->label('Naam')->required()->maxLength(255)->autofocus()->live(onBlur: true),
                    Select::make('company_type')
                        ->label('Soort bedrijf')
                        ->options(VacancyForm::enumOptions(CompanyType::cases()))
                        ->required(),
                    TextInput::make('website')->url()->placeholder('https://www.bedrijf.nl')->live(onBlur: true),
                    TextInput::make('careers_url')
                        ->label('Werken-bij-pagina')
                        ->url()
                        ->placeholder('https://www.bedrijf.nl/werken-bij')
                        ->live(onBlur: true),
                    Checkbox::make('recognized_training_company')
                        ->label('Erkend leerbedrijf (SBB)')
                        ->columnSpanFull(),
                    Textarea::make('description')->label('Beschrijving (optioneel)')->rows(3)->columnSpanFull(),
                ]),

            Step::make('Vestigingen')
                ->description('Elke vestiging is een stip op de kaart')
                ->schema([
                    DuplicateWarning::callout(),
                    Repeater::make('addresses')
                        ->hiddenLabel()
                        ->relationship()
                        ->columns(2)
                        ->minItems(1)
                        ->default([['name' => 'Hoofdvestiging']]) // eerste vestiging heet standaard zo
                        ->addActionLabel('Vestiging toevoegen')
                        ->schema(AddressFields::schema()),
                ]),

            Step::make('Contact')
                ->description('Optioneel')
                ->columns(2)
                ->schema([
                    DuplicateWarning::callout(),
                    TextInput::make('email')->label('E-mail')->email()->live(onBlur: true),
                    TextInput::make('phone_1')->label('Telefoon')->tel()->live(onBlur: true),
                    TextInput::make('linkedin')->label('LinkedIn')->url(),
                ]),

            Step::make('Contactpersonen')
                ->description('Optioneel')
                ->schema([
                    DuplicateWarning::callout(),
                    ContactPersonFields::repeater()->relationship(),
                ]),

            Step::make('Vacatures')
                ->description('Optioneel')
                ->schema([
                    DuplicateWarning::callout(),
                    QuickVacancies::repeater(),
                    DuplicateWarning::confirmation(),
                ]),
        ];
    }

    /** Vacatures pas aanmaken als het bedrijf en zijn vestigingen er zijn */
    protected function afterCreate(): void
    {
        QuickVacancies::create($this->record, $this->data['new_vacancies'] ?? []);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return "{$this->record->name} toegevoegd. Volgende!";
    }

    /** Meteen door met het volgende bedrijf */
    protected function getRedirectUrl(): string
    {
        return static::getUrl();
    }
}
