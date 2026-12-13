<?php

namespace App\Filament\Resources\Companies;

use App\Filament\Company\Resources\MyCompany\RelationManagers\ContactPersonsRelationManager;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\Companies\Pages\QuickAddCompany;
use App\Filament\Resources\Companies\RelationManagers\VacanciesRelationManager;
use App\Filament\Resources\Companies\Schemas\CompanyForm;
use App\Filament\Resources\Companies\Tables\CompaniesTable;
use App\Models\Company;
use BackedEnum;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|\UnitEnum|null $navigationGroup = 'Inhoud';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'bedrijf';

    protected static ?string $pluralModelLabel = 'bedrijven';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return ['Plaats' => $record->addresses->pluck('city')->unique()->join(', ') ?: '—'];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with('addresses');
    }

    /** Extra menu-item voor de snel-toevoegen-wizard */
    public static function getNavigationItems(): array
    {
        return [
            ...parent::getNavigationItems(),
            NavigationItem::make('Bedrijf snel toevoegen')
                ->group(static::getNavigationGroup())
                ->icon(Heroicon::OutlinedBolt)
                ->sort(static::getNavigationSort())
                ->url(fn () => static::getUrl('quick-add'))
                ->isActiveWhen(fn () => request()->routeIs(static::getRouteBaseName().'.quick-add')),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return CompanyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompaniesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            VacanciesRelationManager::class,
            ContactPersonsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCompanies::route('/'),
            'create' => CreateCompany::route('/create'),
            'quick-add' => QuickAddCompany::route('/snel-toevoegen'),
            'edit' => EditCompany::route('/{record}/edit'),
        ];
    }
}
