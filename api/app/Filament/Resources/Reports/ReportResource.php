<?php

namespace App\Filament\Resources\Reports;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Reports\Pages\ManageReports;
use App\Models\Company;
use App\Models\Report;
use App\Models\Vacancy;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/**
 * Meldingen van gebruikers over bedrijven en vacatures afhandelen.
 */
class ReportResource extends Resource
{
    protected static ?string $model = Report::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|\UnitEnum|null $navigationGroup = 'Te doen';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'melding';

    protected static ?string $pluralModelLabel = 'meldingen';

    public static function getNavigationBadge(): ?string
    {
        $count = Report::open()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['reportable', 'user', 'handler']))
            ->columns([
                TextColumn::make('status')->label('Status')
                    ->formatStateUsing(fn (ReportStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (ReportStatus $state) => match ($state) {
                        ReportStatus::Open => 'danger',
                        ReportStatus::Resolved => 'success',
                        ReportStatus::Dismissed => 'gray',
                    }),
                TextColumn::make('reason')->label('Reden')
                    ->formatStateUsing(fn (ReportReason $state) => $state->label())
                    ->wrap(),
                TextColumn::make('reportable')->label('Gemeld')
                    ->state(fn (Report $record) => self::targetLabel($record))
                    ->url(fn (Report $record) => self::targetUrl($record))
                    ->wrap(),
                TextColumn::make('comment')->label('Toelichting')->limit(80)->wrap()->placeholder('—'),
                TextColumn::make('user.email')->label('Gemeld door')->searchable(),
                TextColumn::make('created_at')->label('Wanneer')->since()->sortable(),
                TextColumn::make('handler.name')->label('Afgehandeld door')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(collect(ReportStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()]))
                    ->default(ReportStatus::Open->value),
                SelectFilter::make('reason')
                    ->label('Reden')
                    ->options(collect(ReportReason::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])),
                SelectFilter::make('reportable_type')
                    ->label('Soort')
                    ->options(['company' => 'Bedrijf', 'vacancy' => 'Vacature']),
            ])
            ->recordActions([
                // Snelle actie voor "vacature bestaat niet meer"
                Action::make('deactivate')
                    ->label('Vacature op inactief')
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Report $record) => $record->status === ReportStatus::Open
                        && $record->reportable instanceof Vacancy
                        && $record->reportable->is_active)
                    ->action(function (Report $record) {
                        $record->reportable->markAsGone(auth()->user()); // handelt ook de melding af
                        $record->handle(ReportStatus::Resolved, auth()->user());
                        Notification::make()->title('Vacature staat niet meer op de kaart')->success()->send();
                    }),
                Action::make('resolve')
                    ->label('Afgehandeld')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (Report $record) => $record->status === ReportStatus::Open)
                    ->action(fn (Report $record) => $record->handle(ReportStatus::Resolved, auth()->user())),
                Action::make('dismiss')
                    ->label('Negeren')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('gray')
                    ->visible(fn (Report $record) => $record->status === ReportStatus::Open)
                    ->action(fn (Report $record) => $record->handle(ReportStatus::Dismissed, auth()->user())),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('resolveAll')
                        ->label('Markeer als afgehandeld')
                        ->icon(Heroicon::OutlinedCheck)
                        ->action(fn (Collection $records) => $records->each->handle(ReportStatus::Resolved, auth()->user())),
                    BulkAction::make('dismissAll')
                        ->label('Negeren')
                        ->icon(Heroicon::OutlinedXMark)
                        ->action(fn (Collection $records) => $records->each->handle(ReportStatus::Dismissed, auth()->user())),
                ]),
            ]);
    }

    // "Vacature: Frontend developer (Grachtcode)" of "Bedrijf: Grachtcode"
    private static function targetLabel(Report $report): string
    {
        return match (true) {
            $report->reportable instanceof Vacancy => "Vacature: {$report->reportable->title} ({$report->reportable->company->name})",
            $report->reportable instanceof Company => "Bedrijf: {$report->reportable->name}",
            default => '(verwijderd)',
        };
    }

    // Naar de bewerkpagina van het bedrijf (daar staan ook de vacatures)
    private static function targetUrl(Report $report): ?string
    {
        $company = match (true) {
            $report->reportable instanceof Vacancy => $report->reportable->company,
            $report->reportable instanceof Company => $report->reportable,
            default => null,
        };

        return $company ? CompanyResource::getUrl('edit', ['record' => $company]) : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageReports::route('/'),
        ];
    }
}
