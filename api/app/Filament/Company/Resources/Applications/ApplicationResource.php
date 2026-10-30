<?php

namespace App\Filament\Company\Resources\Applications;

use App\Filament\Company\Resources\Applications\Pages\ListApplications;
use App\Models\DirectApplication;
use App\Models\Vacancy;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Sollicitaties die via "direct solliciteren" binnenkwamen. Alleen wie, wanneer en waarheen:
 * het CV en de motivatie bewaren we niet, die staan in de e-mail aan het bedrijf.
 */
class ApplicationResource extends Resource
{
    protected static ?string $model = DirectApplication::class;

    protected static ?string $slug = 'sollicitaties';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?string $navigationLabel = 'Sollicitaties';

    protected static ?string $modelLabel = 'sollicitatie';

    protected static ?string $pluralModelLabel = 'sollicitaties';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isCompanyAccount();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('vacancy', fn (Builder $query) => $query->where('company_id', auth()->user()?->company_id));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->description('Het CV en de motivatie staan in de e-mail die we naar het sollicitatieadres stuurden; die bewaren we zelf niet.')
            ->columns([
                TextColumn::make('created_at')->label('Ontvangen')->dateTime('j M Y, H:i')->sortable(),
                TextColumn::make('vacancy.title')->label('Vacature')->weight('bold')->wrap(),
                TextColumn::make('user.name')->label('Student'),
                TextColumn::make('user.email')->label('E-mail')
                    ->url(fn (DirectApplication $record) => 'mailto:'.$record->user->email)
                    ->color('primary'),
                TextColumn::make('sent_to')->label('Verstuurd naar')->color('gray'),
            ])
            ->filters([
                SelectFilter::make('vacancy_id')->label('Vacature')
                    ->options(fn () => Vacancy::where('company_id', auth()->user()?->company_id)->orderBy('title')->pluck('title', 'id')),
            ])
            ->emptyStateHeading('Nog geen sollicitaties')
            ->emptyStateDescription('Sollicitaties via "direct solliciteren" op de kaart verschijnen hier.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApplications::route('/'),
        ];
    }
}
