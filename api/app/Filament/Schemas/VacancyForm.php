<?php

namespace App\Filament\Schemas;

use App\Enums\VacancyType;
use App\Enums\WorkMode;
use App\Models\Address;
use App\Models\Company;
use App\Models\Vacancy;
use App\Support\ApplyFields;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Het formulier van een vacature. Gedeeld door de bedrijfspagina (beheer en bedrijfsportaal,
 * met een vast bedrijf) en het vacature-overzicht in het beheer (daar kies je eerst het bedrijf).
 */
class VacancyForm
{
    /**
     * @param  Company|null  $company  null = bedrijf kiezen in het formulier
     */
    public static function components(?Company $company = null): array
    {
        $companyId = fn (Get $get) => $company?->id ?? $get('company_id');

        return [
            Select::make('company_id')
                ->label('Bedrijf')
                ->relationship('company', 'name')
                ->searchable()
                ->preload()
                ->required()
                ->live()
                // Sollicitaties standaard naar het algemene adres van het bedrijf
                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('apply_email', Company::find($state)?->email))
                ->disabledOn('edit')
                ->hidden($company !== null)
                ->columnSpanFull(),
            TextInput::make('title')
                ->label('Titel')
                ->placeholder('bijv. Frontend developer (Vue)')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            Textarea::make('description')
                ->label('Omschrijving / opdracht')
                ->rows(4)
                ->columnSpanFull(),
            Select::make('type')
                ->label('Soort stage')
                ->options(self::enumOptions(VacancyType::cases()))
                ->required(),
            TextInput::make('places')
                ->label('Aantal plekken')
                ->numeric()->minValue(1)->default(1)->required(),
            TextInput::make('url')
                ->label('Link naar de vacature')
                ->placeholder('https://www.bedrijf.nl/vacatures/stage-developer')
                ->url()
                ->maxLength(255)
                ->helperText('Hiermee controleert het team of de vacature nog online staat.')
                ->columnSpanFull(),
            Toggle::make('is_active')
                ->label('Actief (zichtbaar op de kaart)')
                ->default(true)
                ->columnSpanFull(),

            // Alleen vestigingen van dít bedrijf kunnen gekozen worden
            Select::make('addresses')
                ->label('Vestiging(en)')
                ->relationship(
                    'addresses',
                    'city',
                    modifyQueryUsing: fn (Builder $query, Get $get) => $query->where('addresses.company_id', $companyId($get)),
                )
                ->getOptionLabelFromRecordUsing(fn (Address $address) => $address->label())
                ->multiple()
                ->preload()
                ->required()
                // Ook op de server controleren dat elke vestiging bij dit bedrijf hoort
                ->rule(fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get, $companyId) {
                    $ids = collect($value)->filter()->unique();
                    if ($ids->isNotEmpty() && Address::whereIn('id', $ids)->where('company_id', $companyId($get))->count() !== $ids->count()) {
                        $fail('Kies alleen vestigingen van dit bedrijf.');
                    }
                })
                ->default(fn () => $company && $company->addresses()->count() === 1 ? $company->addresses()->pluck('id')->all() : [])
                ->disabled(fn (Get $get) => ! $companyId($get))
                ->helperText($company
                    ? 'Staat de vestiging er niet bij? Voeg hem eerst toe onder "Vestigingen" en sla het bedrijf op.'
                    : 'Kies eerst het bedrijf.')
                ->columnSpanFull(),

            Select::make('tags')
                ->label('Technieken')
                ->relationship('tags', 'name')
                ->multiple()
                ->preload()
                ->createOptionForm([
                    TextInput::make('name')->label('Naam')->required(),
                ])
                ->columnSpanFull(),

            Select::make('work_mode')
                ->label('Werkvorm')
                ->options(self::enumOptions(WorkMode::cases()))
                ->default(WorkMode::OnSite->value)
                ->required(),
            TextInput::make('allowance')
                ->label('Stagevergoeding per maand')
                ->numeric()->minValue(0)->prefix('€')
                ->helperText('Leeg = geen vergoeding'),
            CheckboxList::make('levels')
                ->label('Opleidingsniveau')
                ->relationship('levels', 'name', modifyQueryUsing: fn (Builder $query) => $query->orderBy('sort_order'))
                ->columns(4)
                ->columnSpanFull(),
            CheckboxList::make('start_periods')->label('Startperiode')->options(Vacancy::START_PERIODS)->columns(2),
            DatePicker::make('apply_deadline')
                ->label('Solliciteren kan tot en met')
                ->helperText('Optioneel. Twee dagen na deze datum verdwijnt de vacature vanzelf van de kaart.'),

            self::directApplySection($company?->email),
        ];
    }

    /**
     * "Direct solliciteren": aan/uit, waar de mail heen gaat en welke informatie het bedrijf wil.
     */
    private static function directApplySection(?string $companyEmail): Section
    {
        $fieldSettings = collect(ApplyFields::all())->map(fn (array $field, string $key) => ToggleButtons::make("apply_fields.{$key}")
            ->label($field['label'])
            ->options(['off' => 'Niet vragen', ApplyFields::OPTIONAL => 'Optioneel', ApplyFields::REQUIRED => 'Verplicht'])
            ->colors(['off' => 'gray', ApplyFields::OPTIONAL => 'info', ApplyFields::REQUIRED => 'success'])
            ->default(ApplyFields::defaults()[$key] ?? 'off')
            // Nog nooit ingesteld (bij een bestaande vacature)? Dan "niet vragen" tonen
            ->formatStateUsing(fn (?string $state) => $state ?? 'off')
            ->inline()
            ->grouped()
        )->values()->all();

        return Section::make('Direct solliciteren via developer-stage.nl')
            ->description('Studenten solliciteren dan met één klik vanaf de vacature. Jullie krijgen een e-mail met hun gegevens en bestanden.')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->columnSpanFull()
            ->collapsible()
            ->schema([
                Toggle::make('direct_apply')->label('Direct solliciteren aanzetten')->live(),
                TextInput::make('apply_email')
                    ->label('Sollicitaties sturen naar')
                    ->email()
                    ->default($companyEmail)
                    ->required(fn (Get $get) => (bool) $get('direct_apply'))
                    ->visible(fn (Get $get) => (bool) $get('direct_apply'))
                    ->helperText('Naam en e-mailadres van de student sturen we altijd mee. Antwoorden gaat rechtstreeks naar de student.'),
                Grid::make(1)
                    ->visible(fn (Get $get) => (bool) $get('direct_apply'))
                    ->schema([
                        Text::make('Welke informatie willen jullie van de student?')->weight('semibold'),
                        ...$fieldSettings,
                    ]),
            ]);
    }

    /**
     * @param  array<VacancyType|WorkMode>  $cases
     * @return array<string, string>
     */
    public static function enumOptions(array $cases): array
    {
        return collect($cases)->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all();
    }
}
