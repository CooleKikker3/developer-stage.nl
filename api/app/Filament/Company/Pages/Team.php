<?php

namespace App\Filament\Company\Pages;

use App\Models\CompanyInvitation;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;

/**
 * Wie beheren het bedrijf? Collega's uitnodigen en teamleden beheren.
 */
class Team extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.company.pages.team';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Team';

    protected static ?string $title = 'Team';

    protected static ?int $navigationSort = 10;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isCompanyAccount();
    }

    public function getSubheading(): ?string
    {
        return 'Iedereen in het team kan het bedrijfsprofiel, de vacatures en de reacties op reviews beheren.';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(User::query()->where('company_id', auth()->user()->company_id))
            ->heading('Teamleden')
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Naam')->weight('semibold')
                    ->description(fn (User $record) => $record->is(auth()->user()) ? 'Dit ben jij' : null),
                TextColumn::make('email')->label('E-mail'),
                TextColumn::make('created_at')->label('Account sinds')->date('j F Y'),
            ])
            ->recordActions([
                Action::make('remove')
                    ->label('Uit team halen')
                    ->icon(Heroicon::OutlinedUserMinus)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(fn (User $record) => "{$record->name} kan het bedrijf daarna niet meer beheren. Het account zelf blijft bestaan.")
                    // Jezelf eruit halen kan niet: zo sluit niemand per ongeluk het hele team buiten
                    ->hidden(fn (User $record) => $record->is(auth()->user()))
                    ->action(function (User $record) {
                        abort_unless($record->company_id === auth()->user()->company_id, 403);
                        $record->forceFill(['company_id' => null])->save();
                        Notification::make()->title("{$record->name} is uit het team gehaald")->success()->send();
                    }),
            ])
            ->paginated(false);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('invite')
                ->label('Collega uitnodigen')
                ->icon(Heroicon::OutlinedUserPlus)
                ->modalHeading('Collega uitnodigen')
                ->modalDescription('We sturen een e-mail met een link. Je collega logt in of maakt een account aan met dit e-mailadres.')
                ->modalSubmitActionLabel('Uitnodiging versturen')
                ->schema([
                    TextInput::make('email')->label('E-mailadres van je collega')->email()->required()->maxLength(255),
                ])
                ->action(function (array $data, Action $action) {
                    if (User::where('company_id', auth()->user()->company_id)->where('email', $data['email'])->exists()) {
                        Notification::make()->title('Deze collega zit al in het team')->warning()->send();
                        $action->halt();
                    }

                    CompanyInvitation::send(auth()->user()->company, $data['email'], auth()->user());
                    unset($this->invitations);

                    Notification::make()->title("Uitnodiging verstuurd naar {$data['email']}")->success()->send();
                }),
        ];
    }

    /** Openstaande uitnodigingen (nog niet geaccepteerd en niet verlopen) */
    #[Computed]
    public function invitations(): Collection
    {
        return auth()->user()->company->invitations()->pending()->with('inviter')->latest()->get();
    }

    public function revoke(int $id): void
    {
        auth()->user()->company->invitations()->pending()->findOrFail($id)->delete();
        unset($this->invitations);

        Notification::make()->title('Uitnodiging ingetrokken')->success()->send();
    }

    public function resend(int $id): void
    {
        $invitation = auth()->user()->company->invitations()->pending()->findOrFail($id);
        CompanyInvitation::send(auth()->user()->company, $invitation->email, auth()->user());
        unset($this->invitations);

        Notification::make()->title("Uitnodiging opnieuw verstuurd naar {$invitation->email}")->success()->send();
    }
}
