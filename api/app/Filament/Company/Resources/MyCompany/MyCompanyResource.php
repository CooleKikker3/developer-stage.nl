<?php

namespace App\Filament\Company\Resources\MyCompany;

use App\Filament\Company\Resources\MyCompany\Pages\EditMyCompany;
use App\Filament\Company\Resources\MyCompany\RelationManagers\ContactPersonsRelationManager;
use App\Filament\Company\Resources\MyCompany\RelationManagers\ReviewsRelationManager;
use App\Filament\Resources\Companies\RelationManagers\VacanciesRelationManager;
use App\Filament\Resources\Companies\Schemas\CompanyForm;
use App\Models\Company;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * "Mijn bedrijf" in het bedrijfsportaal. Een bedrijfsaccount ziet en bewerkt
 * alleen zijn eigen bedrijf: alle queries worden beperkt tot users.company_id.
 */
class MyCompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static ?string $slug = 'mijn-bedrijf';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Mijn bedrijf';

    protected static ?string $modelLabel = 'bedrijf';

    // Pas na een goedgekeurde claim
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isCompanyAccount();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereKey(auth()->user()?->company_id);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return CompanyForm::configure($schema, forCompany: true);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')]);
    }

    public static function getRelations(): array
    {
        // Volgorde = volgorde van de tabbladen (?relation=0, 1, 2), na "Profiel"
        return [
            VacanciesRelationManager::class,
            ContactPersonsRelationManager::class,
            ReviewsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            // Er is altijd maar één bedrijf (dat van de gebruiker): geen id in de URL
            'index' => EditMyCompany::route('/'),
        ];
    }
}
