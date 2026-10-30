<?php

namespace App\Filament\Resources\Payments;

use App\Filament\Resources\Payments\Pages\ManagePayments;
use App\Models\Payment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Alle betalingen: Stagepassen en bundels checks. Alleen bekijken; betalingen lopen via Mollie.
 * Per gebruiker: knop "Transacties" in Gebruikers (zelfde lijst, gefilterd).
 */
class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|\UnitEnum|null $navigationGroup = 'Inhoud';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Transacties';

    protected static ?string $modelLabel = 'transactie';

    protected static ?string $pluralModelLabel = 'transacties';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')->label('Datum')->dateTime('j M Y, H:i')->sortable(),
                TextColumn::make('user.name')
                    ->label('Gebruiker')
                    ->description(fn (Payment $record) => $record->user?->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('product')
                    ->label('Product')
                    ->formatStateUsing(fn (string $state, Payment $record) => $state === 'checks' ? "{$record->checks} extra checks" : 'Stagepas')
                    ->badge()
                    ->color(fn (string $state) => $state === 'checks' ? 'info' : 'primary'),
                TextColumn::make('amount_cents')
                    ->label('Bedrag')
                    ->formatStateUsing(fn (int $state) => '€ '.number_format($state / 100, 2, ',', '.'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => [
                        'paid' => 'Betaald',
                        'open' => 'Open',
                        'pending' => 'In behandeling',
                        'authorized' => 'Geautoriseerd',
                        'failed' => 'Mislukt',
                        'canceled' => 'Geannuleerd',
                        'expired' => 'Verlopen',
                    ][$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'paid' => 'success',
                        'open', 'pending', 'authorized' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('mollie_id')
                    ->label('Mollie')
                    ->placeholder('Demo (geen Mollie)')
                    ->copyable()
                    ->fontFamily('mono'),
            ])
            ->filters([
                SelectFilter::make('user')->label('Gebruiker')->relationship('user', 'name')->searchable()->preload(),
                SelectFilter::make('product')->label('Product')->options(['pass' => 'Stagepas', 'checks' => 'Extra checks']),
                SelectFilter::make('status')->label('Status')->options(['paid' => 'Betaald', 'open' => 'Open', 'failed' => 'Mislukt', 'canceled' => 'Geannuleerd', 'expired' => 'Verlopen']),
                TernaryFilter::make('mollie_id')->label('Echte betaling (Mollie)')->nullable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePayments::route('/'),
        ];
    }
}
