<?php

namespace App\Filament\Resources\EducationLevels;

use App\Filament\Resources\EducationLevels\Pages\ManageEducationLevels;
use App\Models\EducationLevel;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Opleidingsniveaus (MBO 2 ... WO Master). Beheren werkt net als bij technieken;
 * de volgorde (slepen) is de volgorde in filters en bij vacatures.
 */
class EducationLevelResource extends Resource
{
    protected static ?string $model = EducationLevel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|\UnitEnum|null $navigationGroup = 'Instellingen';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'opleidingsniveau';

    protected static ?string $pluralModelLabel = 'opleidingsniveaus';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Naam')->placeholder('bijv. HBO Associate degree')->required()->maxLength(50),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->description('Sleep om de volgorde te bepalen. Zo verschijnen ze in de filters en bij vacatures.')
            ->columns([
                TextColumn::make('name')->label('Naam')->weight('semibold'),
                TextColumn::make('vacancies_count')->label('Vacatures')->counts('vacancies'),
            ])
            ->recordActions([
                EditAction::make(),
                // Alleen verwijderen als geen enkele vacature dit niveau gebruikt
                DeleteAction::make()->hidden(fn (EducationLevel $record) => $record->vacancies()->exists()),
            ])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEducationLevels::route('/'),
        ];
    }
}
