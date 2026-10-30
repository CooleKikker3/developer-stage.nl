<?php

namespace App\Filament\Resources\VacancySubmissions;

use App\Enums\ClaimStatus;
use App\Enums\VacancyType;
use App\Enums\WorkMode;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\VacancySubmissions\Pages\ManageVacancySubmissions;
use App\Models\Company;
use App\Models\VacancySubmission;
use App\Services\Geocoder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Vacatures die gebruikers hebben ingestuurd: controleren en op de kaart zetten.
 */
class VacancySubmissionResource extends Resource
{
    protected static ?string $model = VacancySubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|\UnitEnum|null $navigationGroup = 'Te doen';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'ingestuurde vacature';

    protected static ?string $pluralModelLabel = 'ingestuurde vacatures';

    protected static ?string $navigationLabel = 'Ingestuurde vacatures';

    public static function getNavigationBadge(): ?string
    {
        $count = VacancySubmission::pending()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'company']))
            ->columns([
                TextColumn::make('status')->label('Status')
                    ->formatStateUsing(fn (ClaimStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (ClaimStatus $state) => match ($state) {
                        ClaimStatus::Pending => 'warning',
                        ClaimStatus::Approved => 'success',
                        ClaimStatus::Rejected => 'gray',
                    }),
                // "Stagiair backend" + "Bytebrouwerij (nieuw) · Utrecht · Meewerkstage"
                TextColumn::make('title')->label('Vacature')
                    ->weight('semibold')
                    ->description(fn (VacancySubmission $record) => collect([
                        $record->company_name.($record->company ? '' : ' (nieuw)'),
                        $record->city,
                        $record->type?->label(),
                    ])->filter()->join(' · '))
                    ->searchable(),
                // Link of upload, waar het team de vacature kan bekijken
                TextColumn::make('source')->label('Bron')
                    ->state(fn (VacancySubmission $record) => $record->url ? 'Link openen' : ($record->file_name ? 'Upload bekijken' : '—'))
                    ->url(fn (VacancySubmission $record) => $record->url ?? $record->fileUrl(), shouldOpenInNewTab: true)
                    ->icon(fn (VacancySubmission $record) => $record->url ? Heroicon::OutlinedArrowTopRightOnSquare : Heroicon::OutlinedPaperClip)
                    ->color('primary'),
                TextColumn::make('user.email')->label('Ingestuurd door')
                    ->description(fn (VacancySubmission $record) => $record->created_at->diffForHumans())
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ClaimStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()]))
                    ->default(ClaimStatus::Pending->value),
            ])
            ->recordActions([
                self::approveAction(),
                Action::make('reject')
                    ->label('Afwijzen')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (VacancySubmission $record) => $record->status === ClaimStatus::Pending)
                    ->action(fn (VacancySubmission $record) => $record->markHandled(ClaimStatus::Rejected, auth()->user())),
                Action::make('open')
                    ->label('Bekijk bedrijf')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->color('gray')
                    ->visible(fn (VacancySubmission $record) => $record->vacancy !== null)
                    ->url(fn (VacancySubmission $record) => CompanyResource::getUrl('edit', ['record' => $record->vacancy->company_id])),
            ]);
    }

    private static function approveAction(): Action
    {
        return Action::make('approve')
            ->label('Goedkeuren')
            ->icon(Heroicon::OutlinedCheck)
            ->color('success')
            ->modalHeading('Vacature op de kaart zetten')
            ->modalDescription('Controleer de gegevens (open de link of upload) en vul aan waar nodig. De vacature krijgt meteen een gouden keurmerk.')
            ->modalSubmitActionLabel('Goedkeuren en publiceren')
            ->visible(fn (VacancySubmission $record) => $record->status === ClaimStatus::Pending)
            ->fillForm(function (VacancySubmission $record) {
                // Bestaat het bedrijf al (gekozen door de gebruiker, of een bedrijf met precies deze naam)?
                $companyId = $record->company_id ?? Company::where('name', $record->company_name)->value('id');

                return [
                    'new_company' => $companyId === null,
                    'company_id' => $companyId,
                    'new_company_name' => $record->company_name,
                    'city' => $record->city,
                    'title' => $record->title,
                    'type' => $record->type?->value ?? VacancyType::WorkPlacement->value,
                    'url' => $record->url,
                    'description' => $record->description,
                    'places' => 1,
                    'work_mode' => WorkMode::OnSite->value,
                ];
            })
            ->schema([
                Section::make('Bedrijf')
                    ->columns(2)
                    ->schema([
                        Toggle::make('new_company')->label('Nieuw bedrijf aanmaken')->live()->columnSpanFull(),
                        Select::make('company_id')
                            ->label('Bestaand bedrijf')
                            ->options(fn () => Company::orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required(fn (Get $get) => ! $get('new_company'))
                            ->hidden(fn (Get $get) => $get('new_company'))
                            ->columnSpanFull(),
                        TextInput::make('new_company_name')->label('Naam')
                            ->required(fn (Get $get) => $get('new_company'))
                            ->visible(fn (Get $get) => $get('new_company')),
                        TextInput::make('website')->label('Website')->url()
                            ->visible(fn (Get $get) => $get('new_company')),
                        TextInput::make('address_line_1')->label('Adres')
                            ->placeholder('Straat en huisnummer')
                            ->required(fn (Get $get) => $get('new_company'))
                            ->visible(fn (Get $get) => $get('new_company')),
                        TextInput::make('city')->label('Plaats')
                            ->required(fn (Get $get) => $get('new_company'))
                            ->visible(fn (Get $get) => $get('new_company')),
                    ]),
                Section::make('Vacature')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')->label('Titel')->required()->columnSpanFull(),
                        Select::make('type')->label('Soort stage')
                            ->options(collect(VacancyType::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()]))
                            ->required(),
                        Select::make('work_mode')->label('Werkvorm')
                            ->options(collect(WorkMode::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()]))
                            ->required(),
                        TextInput::make('places')->label('Aantal plekken')->numeric()->minValue(1)->required(),
                        TextInput::make('url')->label('Link naar de vacature')->url(),
                        Textarea::make('description')->label('Omschrijving')->rows(4)->columnSpanFull(),
                    ]),
            ])
            ->action(function (VacancySubmission $record, array $data, Action $action, Geocoder $geocoder) {
                $location = null;
                if (! empty($data['new_company'])) {
                    $location = $geocoder->search("{$data['address_line_1']} {$data['city']}");
                    if (! $location) {
                        Notification::make()
                            ->title('Adres niet gevonden')
                            ->body('Controleer adres en plaats van het nieuwe bedrijf.')
                            ->danger()
                            ->send();
                        $action->halt();
                    }
                    $data['company_id'] = null;
                }

                $vacancy = $record->approve($data, auth()->user(), $location);

                Notification::make()
                    ->title('Vacature staat op de kaart')
                    ->body("\"{$vacancy->title}\" bij {$vacancy->company->name}. Vul eventueel niveau, startperiode en technieken aan bij het bedrijf.")
                    ->success()
                    ->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVacancySubmissions::route('/'),
        ];
    }
}
