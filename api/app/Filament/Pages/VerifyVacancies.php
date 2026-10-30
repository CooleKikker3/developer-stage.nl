<?php

namespace App\Filament\Pages;

use App\Models\Vacancy;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;

/**
 * Vacatures één voor één handmatig controleren: staat hij nog online?
 * Altijd alleen actieve vacatures, de langst niet gecontroleerde eerst.
 */
class VerifyVacancies extends Page
{
    protected string $view = 'filament.pages.verify-vacancies';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|\UnitEnum|null $navigationGroup = 'Te doen';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Vacatures controleren';

    protected static ?string $title = 'Vacatures controleren';

    /** @var array<int> Vacatures die je in deze sessie hebt overgeslagen */
    public array $skipped = [];

    #[Computed]
    public function vacancy(): ?Vacancy
    {
        return Vacancy::verificationQueue()
            ->whereNotIn('id', $this->skipped)
            ->with(['company', 'addresses', 'tags', 'levels', 'verifier'])
            ->first();
    }

    /** Actieve vacatures zonder gouden keurmerk (of die nooit gecontroleerd zijn) */
    #[Computed]
    public function dueCount(): int
    {
        return Vacancy::active()->needsVerification()->count();
    }

    /** Voortgang bovenaan de pagina: hoeveel actieve vacatures hebben goud, zilver of niets */
    #[Computed]
    public function stats(): array
    {
        $levels = Vacancy::active()->get(['id', 'verified_at'])->map->verificationLevel();

        return [
            'active' => $levels->count(),
            'gold' => $levels->filter(fn ($level) => $level === 'gold')->count(),
            'silver' => $levels->filter(fn ($level) => $level === 'silver')->count(),
            'none' => $levels->filter(fn ($level) => $level === null)->count(),
        ];
    }

    /** De volgende vacatures in de wachtrij, zodat je ziet wat er nog komt */
    #[Computed]
    public function upcoming(): Collection
    {
        return Vacancy::verificationQueue()
            ->whereNotIn('id', [...$this->skipped, $this->vacancy?->id])
            ->with('company')
            ->limit(5)
            ->get();
    }

    /**
     * Waarom staat deze vacature bovenaan? Lijst met [kleur, icoon, tekst].
     *
     * @return array<array{0: string, 1: string, 2: string}>
     */
    public function reasons(Vacancy $vacancy): array
    {
        $reasons = [];

        if ($vacancy->gone_reports_count) {
            $reasons[] = ['danger', 'heroicon-o-flag', "{$vacancy->gone_reports_count}× door een gebruiker gemeld als \"bestaat niet meer\""];
        }

        $reasons[] = match ($vacancy->link_status) {
            'broken' => ['danger', 'heroicon-o-link-slash', "Automatische check: de link werkt niet ({$vacancy->link_detail})"],
            'redirected' => ['warning', 'heroicon-o-arrow-uturn-right', 'Automatische check: de link stuurt door naar een andere pagina'],
            'unknown' => ['gray', 'heroicon-o-question-mark-circle', "Automatische check lukte niet ({$vacancy->link_detail})"],
            'ok' => ['success', 'heroicon-o-link', 'Automatische check: de link werkt ('.$vacancy->link_checked_at->diffForHumans().')'],
            default => ['gray', 'heroicon-o-link', $vacancy->url ? 'Link nog niet automatisch gecontroleerd' : 'Geen link: zoek de vacature op de website'],
        };

        $reasons[] = $vacancy->verified_at
            ? ['gray', 'heroicon-o-clock', 'Laatst met de hand gecontroleerd '.$vacancy->verified_at->diffForHumans().($vacancy->verifier ? " door {$vacancy->verifier->name}" : '')]
            : ['warning', 'heroicon-o-clock', 'Nog nooit met de hand gecontroleerd'];

        return $reasons;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Vacancy::active()->needsVerification()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function stillExistsAction(): Action
    {
        return Action::make('stillExists')
            ->label('Bestaat nog')
            ->icon(Heroicon::OutlinedCheck)
            ->color('success')
            ->size('lg')
            ->action(function () {
                $this->vacancy->markAsVerified(auth()->user());
                Notification::make()->title('Gecontroleerd: staat nog online')->success()->send();
                $this->next();
            });
    }

    public function goneAction(): Action
    {
        return Action::make('gone')
            ->label('Bestaat niet meer')
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')
            ->size('lg')
            ->action(function () {
                $vacancy = $this->vacancy;
                $vacancy->markAsGone(auth()->user());
                Notification::make()
                    ->title('Op inactief gezet')
                    ->body("\"{$vacancy->title}\" staat niet meer op de kaart. Terugzetten kan bij het bedrijf onder Vacatures.")
                    ->warning()
                    ->send();
                $this->next();
            });
    }

    public function skipAction(): Action
    {
        return Action::make('skip')
            ->label('Overslaan')
            ->color('gray')
            ->size('lg')
            ->action(function () {
                $this->skipped[] = $this->vacancy->id;
                $this->next();
            });
    }

    // Opnieuw ophalen, zodat de volgende vacature verschijnt
    private function next(): void
    {
        unset($this->vacancy, $this->dueCount, $this->stats, $this->upcoming);
    }
}
