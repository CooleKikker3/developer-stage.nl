<?php

namespace App\Filament\Company\Resources\MyCompany\RelationManagers;

use App\Models\ContactPerson;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Contactpersonen als eigen tabblad in het bedrijfsportaal.
 * Studenten zien ze bij het bedrijf onder "Contact", met hun functie.
 */
class ContactPersonsRelationManager extends RelationManager
{
    protected static string $relationship = 'contactPersons';

    protected static ?string $title = 'Contactpersonen';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedUserCircle;

    protected static ?string $modelLabel = 'contactpersoon';

    protected static ?string $pluralModelLabel = 'contactpersonen';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->label('Naam')->required()->maxLength(255),
                TextInput::make('job_title')
                    ->label('Functie')
                    ->placeholder('bijv. Stagebegeleider, Recruiter, Teamlead')
                    ->helperText('Zo weten studenten bij wie ze moeten zijn.')
                    ->maxLength(100),
                TextInput::make('email')->label('E-mail')->email()->maxLength(255),
                TextInput::make('phone')->label('Telefoon')->tel()->maxLength(50),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->description('Studenten zien deze mensen bij jullie bedrijf onder "Contact".')
            ->columns([
                TextColumn::make('name')->label('Naam')->weight('semibold')
                    ->description(fn (ContactPerson $record) => $record->job_title),
                TextColumn::make('email')->label('E-mail')->placeholder('—')->copyable(),
                TextColumn::make('phone')->label('Telefoon')->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make()->label('Contactpersoon toevoegen')->icon(Heroicon::OutlinedPlus),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('Nog geen contactpersonen')
            ->emptyStateDescription('Voeg iemand toe bij wie studenten terechtkunnen, bijvoorbeeld de stagebegeleider.')
            ->paginated(false);
    }
}
