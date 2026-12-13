<?php

namespace App\Filament\Schemas;

use App\Enums\VacancyType;
use App\Enums\WorkMode;
use App\Models\Company;
use App\Models\EducationLevel;
use App\Models\Tag;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

/**
 * Snel vacatures toevoegen bij een nieuw bedrijf (alleen de basis), gedeeld door
 * "Bedrijf snel toevoegen" en "Bedrijven verzamelen".
 */
class QuickVacancies
{
    public static function repeater(): Repeater
    {
        return Repeater::make('new_vacancies')
            ->label('Vacatures')
            ->helperText('Komen op alle vestigingen van dit bedrijf. De rest (omschrijving, vergoeding, direct solliciteren) vul je later aan bij het bedrijf.')
            ->defaultItems(0)
            ->columns(2)
            ->addActionLabel('Vacature toevoegen')
            ->dehydrated(false)
            ->collapsible()
            ->itemLabel(fn (array $state) => $state['title'] ?? null)
            ->schema([
                TextInput::make('title')->label('Titel')->required()->maxLength(255)->columnSpanFull(),
                Select::make('type')
                    ->label('Soort stage')
                    ->options(VacancyForm::enumOptions(VacancyType::cases()))
                    ->required(),
                TextInput::make('url')->label('Link naar de vacature')->url()->maxLength(255),
                DatePicker::make('apply_deadline')
                    ->label('Solliciteren kan tot en met')
                    ->helperText('Optioneel. Twee dagen na deze datum verdwijnt de vacature vanzelf van de kaart.'),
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
            ]);
    }

    /** Vacatures aanmaken, actief en op alle vestigingen van het bedrijf */
    public static function create(Company $company, array $items): void
    {
        $addressIds = $company->addresses()->pluck('id');

        foreach ($items as $item) {
            $vacancy = $company->vacancies()->create([
                'title' => $item['title'],
                'type' => $item['type'],
                'url' => ($item['url'] ?? null) ?: null,
                'apply_deadline' => ($item['apply_deadline'] ?? null) ?: null,
                'work_mode' => WorkMode::OnSite,
                'places' => 1,
                'is_active' => true,
            ]);
            $vacancy->addresses()->sync($addressIds);
            $vacancy->levels()->sync($item['levels'] ?? []);
            $vacancy->tags()->sync($item['tags'] ?? []);
        }
    }
}
