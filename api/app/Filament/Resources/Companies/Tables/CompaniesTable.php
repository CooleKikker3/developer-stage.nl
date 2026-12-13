<?php

namespace App\Filament\Resources\Companies\Tables;

use App\Models\Address;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Naam')->searchable()->sortable(),
                TextColumn::make('addresses.city')->label('Vestigingen')->listWithLineBreaks()->distinctList(),
                IconColumn::make('claimed_at')->label('Geclaimd')
                    ->state(fn ($record) => $record->isClaimed())
                    ->boolean()
                    ->tooltip('Het bedrijf beheert zijn profiel zelf'),
                TextColumn::make('vacancies_count')
                    ->label('Actieve vacatures')
                    ->counts(['vacancies' => fn (Builder $query) => $query->active()])
                    ->sortable()
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'gray'),
                TextColumn::make('updated_at')->label('Bijgewerkt')->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('has_open_vacancies')
                    ->label('Actieve vacatures')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('vacancies', fn (Builder $query) => $query->active()),
                        false: fn (Builder $query) => $query->whereDoesntHave('vacancies', fn (Builder $query) => $query->active()),
                    ),
                TernaryFilter::make('careers_url')
                    ->label('Werken-bij-pagina')
                    ->nullable(),
                Filter::make('wrong_address')
                    ->label('Adres klopt niet')
                    ->query(fn (Builder $query) => $query->whereIn('id', Address::companiesWithWrongAddresses())),
            ])
            ->recordActions([
                // Snel kijken of er nieuwe vacatures zijn
                Action::make('careers')
                    ->label('Werken bij')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn ($record) => $record->careers_url, shouldOpenInNewTab: true)
                    ->visible(fn ($record) => filled($record->careers_url)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
