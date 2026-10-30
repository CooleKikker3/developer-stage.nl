<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Filament\Schemas\VacancyForm;
use App\Filament\Schemas\VacancyTable;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Vacatures van één bedrijf: tabblad op de bedrijfspagina (beheer én bedrijfsportaal).
 */
class VacanciesRelationManager extends RelationManager
{
    protected static string $relationship = 'vacancies';

    protected static ?string $title = 'Vacatures';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedBriefcase;

    protected static ?string $modelLabel = 'vacature';

    protected static ?string $pluralModelLabel = 'vacatures';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components(VacancyForm::components($this->getOwnerRecord()));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns(VacancyTable::columns())
            ->filters(VacancyTable::filters())
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
