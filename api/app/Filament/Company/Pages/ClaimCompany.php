<?php

namespace App\Filament\Company\Pages;

use App\Enums\ClaimStatus;
use App\Models\Company;
use App\Models\CompanyClaim;
use App\Support\EmailDomain;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Computed;

/**
 * Eerste stap voor een bedrijfsaccount: aangeven welk bedrijf van jou is.
 * Hoort je (bevestigde) e-mailadres bij de website van het bedrijf, dan ben je meteen binnen.
 * Anders controleert een beheerder de aanvraag.
 */
class ClaimCompany extends Page
{
    protected string $view = 'filament.company.pages.claim-company';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Bedrijf claimen';

    protected static ?string $title = 'Claim je bedrijf';

    protected static ?string $slug = 'claimen';

    /** @var array<string, mixed> */
    public ?array $data = [];

    // Alleen zolang je nog geen bedrijf beheert
    public static function canAccess(): bool
    {
        return ! auth()->user()?->isCompanyAccount();
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    #[Computed]
    public function pendingClaim(): ?CompanyClaim
    {
        return auth()->user()->companyClaims()->pending()->latest()->first();
    }

    #[Computed]
    public function rejectedClaim(): ?CompanyClaim
    {
        return auth()->user()->companyClaims()->where('status', ClaimStatus::Rejected)->latest()->first();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Toggle::make('is_new')
                    ->label('Mijn bedrijf staat nog niet op developer-stage.nl')
                    ->live(),
                Select::make('company_id')
                    ->label('Welk bedrijf?')
                    ->options(fn () => Company::whereNull('claimed_at')->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(fn (Get $get) => ! $get('is_new'))
                    ->hidden(fn (Get $get) => $get('is_new')),
                TextInput::make('company_name')
                    ->label('Naam van je bedrijf')
                    ->maxLength(255)
                    ->required(fn (Get $get) => $get('is_new'))
                    ->visible(fn (Get $get) => $get('is_new')),
                TextInput::make('website')
                    ->label('Website van je bedrijf')
                    ->placeholder('https://www.jullie-bedrijf.nl')
                    ->url()
                    ->maxLength(255)
                    ->required(fn (Get $get) => $get('is_new'))
                    ->visible(fn (Get $get) => $get('is_new'))
                    ->helperText('Gebruik je een e-mailadres van dit domein? Dan ben je meteen binnen.'),
                TextInput::make('job_title')
                    ->label('Jouw functie')
                    ->placeholder('bijv. HR-medewerker, teamlead, eigenaar')
                    ->required()
                    ->maxLength(100),
                Textarea::make('message')
                    ->label('Toelichting (optioneel)')
                    ->rows(3)
                    ->maxLength(1000),
            ]);
    }

    public function submitAction(): Action
    {
        return Action::make('submit')
            ->label('Claim versturen')
            ->submit('submit');
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $user = auth()->user();

        $company = empty($data['is_new']) ? Company::whereNull('claimed_at')->findOrFail($data['company_id']) : null;

        // Bestaand bedrijf: alleen de website die wij al kennen telt (anders kan iemand zijn eigen domein opgeven)
        $website = $company ? $company->website : ($data['website'] ?? null);
        $matches = $user->hasVerifiedEmail() && EmailDomain::matches($user->email, $website);

        $claim = $user->companyClaims()->create([
            'company_id' => $company?->id,
            'company_name' => $company?->name ?? $data['company_name'],
            'website' => $company ? null : $website,
            'job_title' => $data['job_title'],
            'message' => $data['message'] ?? null,
        ]);
        $claim->forceFill(['email_domain_matches' => $matches])->save();

        if ($matches) {
            $claim->approve();
            Notification::make()
                ->title('Welkom! Je beheert nu '.$claim->company_name.'.')
                ->body('Je e-mailadres hoort bij de website van het bedrijf, dus je bent meteen binnen.')
                ->success()
                ->send();
            $this->redirect(Overview::getUrl());

            return;
        }

        unset($this->pendingClaim);
        Notification::make()
            ->title('Bedankt! We bekijken je aanvraag zo snel mogelijk.')
            ->body('Je krijgt toegang tot je bedrijf zodra een beheerder de claim heeft goedgekeurd.')
            ->success()
            ->send();
    }
}
