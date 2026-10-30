<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\LetterCheck;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'Instellingen';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'gebruiker';

    protected static ?string $pluralModelLabel = 'gebruikers';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return array_filter([
            'E-mail' => $record->email,
            'Bedrijf' => $record->company?->name,
            'Rol' => $record->is_admin ? 'Beheerder' : null,
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Naam')->required()->maxLength(255),
                TextInput::make('email')->label('E-mail')->email()->required()->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->label('Wachtwoord')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->required(fn (string $operation) => $operation === 'create')
                    // Leeg laten bij bewerken = wachtwoord niet wijzigen
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Leeg laten om het huidige wachtwoord te houden.' : null),
                Select::make('company_id')
                    ->label('Bedrijfsaccount van')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload()
                    ->helperText('Leeg = student. Normaal regelt een goedgekeurde bedrijfsclaim dit vanzelf.'),
                Toggle::make('has_pass')
                    ->label('Stagepas')
                    ->helperText('Aan = gratis gegeven of gekocht. Uit = ingetrokken (bijv. na terugbetalen in Mollie).')
                    ->formatStateUsing(fn (?User $record) => $record?->pass_purchased_at !== null),
                TextInput::make('extra_checks')
                    ->label('Extra brief- en CV-checks')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->helperText(fn (?User $record) => $record?->hasPass()
                        ? 'Bovenop de '.LetterCheck::perPass().' van de Stagepas. Gebruikt: '.$record->letterChecks()->count().', nog over: '.$record->checksLeft().'.'
                        : 'Telt pas mee als de gebruiker de Stagepas heeft.'),
                Toggle::make('is_admin')
                    ->label('Beheerder')
                    ->helperText('Beheerders kunnen inloggen op dit beheerpaneel.')
                    // Jezelf geen beheerder-af maken, anders sluit je jezelf buiten
                    ->disabled(fn (?User $record) => $record?->is(auth()->user())),
            ]);
    }

    /**
     * is_admin staat bewust niet in $fillable (anders kan iemand zichzelf via
     * /api/register beheerder maken), dus hier opslaan met forceFill.
     */
    public static function saveUser(User $user, array $data): User
    {
        // Schakelaar "Stagepas" omzetten naar de datum (bewaren als hij al aan stond)
        if (array_key_exists('has_pass', $data)) {
            $data['pass_purchased_at'] = $data['has_pass'] ? ($user->pass_purchased_at ?? now()) : null;
            unset($data['has_pass']);
        }

        $user->forceFill($data)->save();

        return $user;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Naam')->searchable()->sortable(),
                TextColumn::make('email')->label('E-mail')->searchable(),
                IconColumn::make('is_admin')->label('Beheerder')->boolean(),
                TextColumn::make('pass_purchased_at')->label('Stagepas')->date('j M Y')->placeholder('—')->sortable(),
                TextColumn::make('checks_left')
                    ->label('Checks over')
                    ->state(fn (User $record) => $record->hasPass() ? $record->checksLeft() : null)
                    ->placeholder('—'),
                TextColumn::make('company.name')->label('Bedrijf')->placeholder('—'),
                TextColumn::make('applications_count')->label('Bewaarde bedrijven')->counts('applications'),
                TextColumn::make('created_at')->label('Aangemaakt')->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_admin')->label('Beheerder'),
                TernaryFilter::make('pass_purchased_at')->label('Stagepas')->nullable(),
            ])
            ->recordActions([
                EditAction::make()->using(fn (User $record, array $data) => static::saveUser($record, $data)),
                Action::make('payments')
                    ->label('Transacties')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('gray')
                    ->url(fn (User $record) => PaymentResource::getUrl(parameters: ['filters' => ['user' => ['value' => $record->id]]])),
                DeleteAction::make()->hidden(fn (User $record) => $record->is(auth()->user())),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
