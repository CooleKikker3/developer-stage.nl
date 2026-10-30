<?php

namespace App\Filament\Resources\CompanyClaims;

use App\Enums\ClaimStatus;
use App\Filament\Resources\CompanyClaims\Pages\ManageCompanyClaims;
use App\Models\CompanyClaim;
use App\Support\EmailDomain;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Bedrijfsclaims goedkeuren of afwijzen: wie mag welk bedrijf beheren?
 */
class CompanyClaimResource extends Resource
{
    protected static ?string $model = CompanyClaim::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|\UnitEnum|null $navigationGroup = 'Te doen';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'bedrijfsclaim';

    protected static ?string $pluralModelLabel = 'bedrijfsclaims';

    public static function getNavigationBadge(): ?string
    {
        $count = CompanyClaim::pending()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'company']))
            ->columns([
                TextColumn::make('status')->label('Status')
                    ->formatStateUsing(fn (ClaimStatus $state) => $state->label())
                    ->badge()
                    ->color(fn (ClaimStatus $state) => match ($state) {
                        ClaimStatus::Pending => 'warning',
                        ClaimStatus::Approved => 'success',
                        ClaimStatus::Rejected => 'gray',
                    }),
                TextColumn::make('company_name')->label('Bedrijf')
                    ->description(fn (CompanyClaim $record) => $record->company ? 'Bestaand bedrijf' : 'Nieuw bedrijf')
                    ->searchable(),
                TextColumn::make('email_domain_matches')->label('E-maildomein')
                    ->badge()
                    ->state(fn (CompanyClaim $record) => $record->email_domain_matches
                        ? 'Hoort bij de website'
                        : '@'.EmailDomain::ofEmail($record->user->email).' hoort niet bij '.(EmailDomain::ofWebsite($record->company?->website ?? $record->website) ?? 'een bekende website'))
                    ->color(fn (CompanyClaim $record) => $record->email_domain_matches ? 'success' : 'warning')
                    ->wrap(),
                TextColumn::make('user.email')->label('Aanvrager')
                    ->description(fn (CompanyClaim $record) => trim($record->user->name.' · '.$record->job_title, ' ·'))
                    ->searchable(),
                TextColumn::make('message')->label('Bericht')->limit(60)->wrap()->placeholder('—'),
                TextColumn::make('created_at')->label('Aangevraagd')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(ClaimStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()]))
                    ->default(ClaimStatus::Pending->value),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Goedkeuren')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(fn (CompanyClaim $record) => "{$record->user->email} gaat \"{$record->company_name}\" beheren. "
                        .'Controleer eerst of de aanvrager echt bij het bedrijf werkt, bijvoorbeeld via LinkedIn of door het bedrijf te bellen.')
                    ->visible(fn (CompanyClaim $record) => $record->status === ClaimStatus::Pending)
                    ->action(function (CompanyClaim $record) {
                        $company = $record->approve(auth()->user());
                        Notification::make()->title("{$company->name} is nu geclaimd")->success()->send();
                    }),
                Action::make('reject')
                    ->label('Afwijzen')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (CompanyClaim $record) => $record->status === ClaimStatus::Pending)
                    ->action(fn (CompanyClaim $record) => $record->reject(auth()->user())),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCompanyClaims::route('/'),
        ];
    }
}
