<?php

namespace App\Filament\Resources\Vacancies;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Vacancies\Pages\ManageVacancies;
use App\Filament\Schemas\VacancyForm;
use App\Filament\Schemas\VacancyTable;
use App\Models\Vacancy;
use App\Support\SeoUrls;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Alle vacatures van alle bedrijven in één lijst, met filters op keurmerk en linkcheck.
 * Per bedrijf staan ze ook op de bedrijfspagina (VacanciesRelationManager).
 */
class VacancyResource extends Resource
{
    protected static ?string $model = Vacancy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|\UnitEnum|null $navigationGroup = 'Inhoud';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'vacature';

    protected static ?string $pluralModelLabel = 'vacatures';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components(VacancyForm::components());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['company', 'addresses']))
            ->columns(VacancyTable::columns(withCompany: true))
            ->filters(VacancyTable::filters(withCompany: true))
            ->recordActions([
                EditAction::make()->modalWidth('4xl'),
                ActionGroup::make([
                    Action::make('verified')
                        ->label('Gecontroleerd: bestaat nog')
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('success')
                        ->visible(fn (Vacancy $record) => $record->is_active)
                        ->action(function (Vacancy $record) {
                            $record->markAsVerified(auth()->user());
                            Notification::make()->title('Gouden keurmerk gegeven')->success()->send();
                        }),
                    Action::make('gone')
                        ->label('Bestaat niet meer')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->visible(fn (Vacancy $record) => $record->is_active)
                        ->requiresConfirmation()
                        ->modalDescription('De vacature verdwijnt van de kaart. Terugzetten kan door hem weer op actief te zetten.')
                        ->action(fn (Vacancy $record) => $record->markAsGone(auth()->user())),
                    Action::make('company')
                        ->label('Naar het bedrijf')
                        ->icon(Heroicon::OutlinedBuildingOffice2)
                        ->url(fn (Vacancy $record) => CompanyResource::getUrl('edit', ['record' => $record->company_id])),
                    Action::make('map')
                        ->label('Bekijk op de kaart')
                        ->icon(Heroicon::OutlinedMap)
                        ->visible(fn (Vacancy $record) => $record->is_active)
                        ->url(fn (Vacancy $record) => SeoUrls::vacancy($record), shouldOpenInNewTab: true),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deactivate')
                        ->label('Op inactief zetten')
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => false]))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'company.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return ['Bedrijf' => $record->company->name, 'Status' => $record->is_active ? 'Actief' : 'Inactief'];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with('company');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVacancies::route('/'),
        ];
    }
}
