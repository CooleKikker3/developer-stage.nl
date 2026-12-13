<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Enums\CompanyType;
use App\Enums\VacancyType;
use App\Enums\WorkMode;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Schemas\AddressFields;
use App\Filament\Schemas\VacancyForm;
use App\Models\Company;
use App\Models\EducationLevel;
use App\Models\Tag;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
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
                    TextInput::make('name')->label('Naam')->required()->maxLength(255)->autofocus(),
                    Select::make('company_type')
                        ->label('Soort bedrijf')
                        ->options(VacancyForm::enumOptions(CompanyType::cases()))
                        ->required(),
                    TextInput::make('website')->url()->placeholder('https://www.bedrijf.nl'),
                    TextInput::make('careers_url')
                        ->label('Werken-bij-pagina')
                        ->url()
                        ->placeholder('https://www.bedrijf.nl/werken-bij'),
                    Checkbox::make('recognized_training_company')
                        ->label('Erkend leerbedrijf (SBB)')
                        ->columnSpanFull(),
                    Textarea::make('description')->label('Beschrijving (optioneel)')->rows(3)->columnSpanFull(),
                ]),

            Step::make('Vestigingen')
                ->description('Elke vestiging is een stip op de kaart')
                ->schema([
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
                    TextInput::make('email')->label('E-mail')->email(),
                    TextInput::make('phone_1')->label('Telefoon')->tel(),
                    TextInput::make('linkedin')->label('LinkedIn')->url(),
                ]),

            Step::make('Vacatures')
                ->description('Optioneel')
                ->schema([
                    Repeater::make('new_vacancies')
                        ->label('Vacatures')
                        ->helperText('Komen op alle vestigingen van dit bedrijf. De rest (omschrijving, vergoeding, direct solliciteren) vul je later aan bij het bedrijf.')
                        ->defaultItems(0)
                        ->columns(2)
                        ->addActionLabel('Vacature toevoegen')
                        ->dehydrated(false)
                        ->itemLabel(fn (array $state) => $state['title'] ?? null)
                        ->schema([
                            TextInput::make('title')->label('Titel')->required()->maxLength(255)->columnSpanFull(),
                            Select::make('type')
                                ->label('Soort stage')
                                ->options(VacancyForm::enumOptions(VacancyType::cases()))
                                ->required(),
                            TextInput::make('url')->label('Link naar de vacature')->url()->maxLength(255),
                            CheckboxList::make('levels')
                                ->label('Opleidingsniveau')
                                ->options(fn () => EducationLevel::orderBy('sort_order')->pluck('name', 'id'))
                                ->columns(4)
                                ->columnSpanFull(),
                            Select::make('tags')
                                ->label('Technieken')
                                ->options(fn () => Tag::orderBy('name')->pluck('name', 'id'))
                                ->multiple()
                                ->searchable()
                                ->columnSpanFull(),
                        ]),
                ]),
        ];
    }

    /** Vacatures pas aanmaken als het bedrijf en zijn vestigingen er zijn */
    protected function afterCreate(): void
    {
        /** @var Company $company */
        $company = $this->record;
        $addressIds = $company->addresses()->pluck('id');

        foreach ($this->data['new_vacancies'] ?? [] as $item) {
            $vacancy = $company->vacancies()->create([
                'title' => $item['title'],
                'type' => $item['type'],
                'url' => $item['url'] ?: null,
                'work_mode' => WorkMode::OnSite,
                'places' => 1,
                'is_active' => true,
            ]);
            $vacancy->addresses()->sync($addressIds);
            $vacancy->levels()->sync($item['levels'] ?? []);
            $vacancy->tags()->sync($item['tags'] ?? []);
        }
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
