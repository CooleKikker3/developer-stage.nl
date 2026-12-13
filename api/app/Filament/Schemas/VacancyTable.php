<?php

namespace App\Filament\Schemas;

use App\Enums\VacancyType;
use App\Models\Vacancy;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kolommen en filters van een vacaturelijst. Gedeeld door de bedrijfspagina en het vacature-overzicht.
 */
class VacancyTable
{
    /**
     * @param  bool  $withCompany  true in het overzicht van alle vacatures
     */
    public static function columns(bool $withCompany = false): array
    {
        return array_values(array_filter([
            TextColumn::make('title')->label('Titel')->searchable()->sortable()->wrap()
                ->description(fn (Vacancy $record) => $withCompany ? $record->company->name : null),
            TextColumn::make('type')->label('Soort')
                ->formatStateUsing(fn (VacancyType $state) => $state->label())
                ->badge()
                ->color(fn (VacancyType $state) => $state === VacancyType::Graduation ? 'warning' : 'info'),
            IconColumn::make('is_active')->label('Actief')->boolean(),
            TextColumn::make('keurmerk')->label('Keurmerk')
                ->state(fn (Vacancy $record) => $record->verificationLevel() ?? 'none')
                ->badge()
                ->formatStateUsing(fn (string $state) => ['gold' => 'Goud', 'silver' => 'Zilver'][$state] ?? 'Geen')
                ->color(fn (string $state) => ['gold' => 'warning', 'silver' => 'gray'][$state] ?? 'danger')
                ->tooltip(fn (Vacancy $record) => $record->verified_at ? 'Gecontroleerd '.$record->verified_at->diffForHumans() : 'Nooit gecontroleerd'),
            TextColumn::make('direct_applications_count')
                ->label('Direct solliciteren')
                ->counts('directApplications')
                ->formatStateUsing(fn (int $state, Vacancy $record) => $record->direct_apply ? "Aan · {$state} ontvangen" : 'Uit')
                ->badge()
                ->color(fn (Vacancy $record) => $record->direct_apply ? 'success' : 'gray')
                ->toggleable(isToggledHiddenByDefault: $withCompany),
            // Anoniem geteld op de kaart (zie VacancyStatsController)
            TextColumn::make('view_count')->label('Bekeken')->numeric()->sortable()
                ->tooltip('Hoe vaak de vacature is opengeklapt op de kaart'),
            TextColumn::make('click_count')->label('Doorgeklikt')->numeric()->sortable()
                ->tooltip('Hoe vaak iemand doorklikte om te solliciteren'),
            TextColumn::make('apply_deadline')->label('Deadline')->date('j M Y')->sortable()->placeholder('—')
                ->color(fn (Vacancy $record) => $record->apply_deadline?->lt(today()->addDays(7)) ? 'danger' : null)
                ->toggleable(),
            TextColumn::make('places')->label('Plekken')->sortable()->toggleable(isToggledHiddenByDefault: $withCompany),
            TextColumn::make('addresses.city')->label('Vestiging(en)')->listWithLineBreaks(),
            TextColumn::make('link_status')->label('Linkcheck')
                ->badge()
                ->formatStateUsing(fn (string $state) => match ($state) {
                    'ok' => 'Werkt',
                    'broken' => 'Kapot',
                    'redirected' => 'Doorgestuurd',
                    default => 'Onbekend',
                })
                ->color(fn (string $state) => match ($state) {
                    'ok' => 'success',
                    'broken' => 'danger',
                    'redirected' => 'warning',
                    default => 'gray',
                })
                ->tooltip(fn (Vacancy $record) => $record->link_detail)
                ->placeholder('—'),
            TextColumn::make('url')->label('Link')
                ->formatStateUsing(fn () => 'Bekijk')
                ->url(fn (Vacancy $record) => $record->url, shouldOpenInNewTab: true)
                ->placeholder('—'),
            $withCompany ? TextColumn::make('created_at')->label('Geplaatst')->since()->sortable() : null,
        ]));
    }

    public static function filters(bool $withCompany = false): array
    {
        return array_values(array_filter([
            TernaryFilter::make('is_active')->label('Actief')->default($withCompany ? true : null),
            SelectFilter::make('keurmerk')
                ->label('Keurmerk')
                ->options(['gold' => 'Goud', 'silver' => 'Zilver', 'none' => 'Geen (verlopen of nooit)'])
                ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                    'gold' => $query->where('verified_at', '>=', now()->subDays(Vacancy::GOLD_DAYS)),
                    'silver' => $query->where('verified_at', '<', now()->subDays(Vacancy::GOLD_DAYS))
                        ->where('verified_at', '>=', now()->subDays(Vacancy::SILVER_DAYS)),
                    'none' => $query->where(fn (Builder $query) => $query->whereNull('verified_at')
                        ->orWhere('verified_at', '<', now()->subDays(Vacancy::SILVER_DAYS))),
                    default => $query,
                }),
            SelectFilter::make('link_status')
                ->label('Linkcheck')
                ->options(['broken' => 'Kapot', 'redirected' => 'Doorgestuurd', 'ok' => 'Werkt']),
            Filter::make('no_link')->label('Zonder link')->query(fn (Builder $query) => $query->whereNull('url')),
            SelectFilter::make('type')->label('Soort')->options(VacancyForm::enumOptions(VacancyType::cases())),
            $withCompany ? SelectFilter::make('company')->label('Bedrijf')->relationship('company', 'name')->searchable()->preload() : null,
        ]));
    }
}
