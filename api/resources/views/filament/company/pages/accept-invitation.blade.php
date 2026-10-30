<x-filament-panels::page>
    <style>
        .inv { max-width: 34rem; margin: 0 auto; text-align: center; }
        .inv-icon { width: 3.5rem; height: 3.5rem; margin: 0 auto 1rem; color: var(--primary-500); }
        .inv-icon.bad { color: var(--gray-400); }
        .inv h2 { margin: 0 0 0.5rem; font-size: 1.4rem; font-weight: 700; }
        .inv p { margin: 0 0 1.25rem; line-height: 1.6; color: var(--gray-600); }
        .dark .inv p { color: var(--gray-300); }
    </style>

    @php($state = $this->state())

    <x-filament::section>
        <div class="inv">
            @if ($state === 'ok')
                <x-filament::icon icon="heroicon-o-user-group" class="inv-icon" />
                <h2>Beheer {{ $this->invitation->company->name }} mee</h2>
                <p>
                    {{ $this->invitation->inviter?->name ?? 'Een collega' }} heeft je uitgenodigd. Je kunt dan vacatures
                    plaatsen en bijwerken en reageren op ervaringen van stagiairs.
                </p>
                <x-filament::button wire:click="accept" size="lg" icon="heroicon-m-check">
                    Uitnodiging accepteren
                </x-filament::button>
            @elseif ($state === 'wrong-account')
                <x-filament::icon icon="heroicon-o-envelope" class="inv-icon bad" />
                <h2>Deze uitnodiging is voor een ander e-mailadres</h2>
                <p>
                    De uitnodiging is verstuurd naar <strong>{{ $this->invitation->email }}</strong>, maar je bent
                    ingelogd als {{ auth()->user()->email }}. Log uit en log in (of registreer) met het juiste e-mailadres.
                </p>
            @elseif ($state === 'other-company')
                <x-filament::icon icon="heroicon-o-building-office-2" class="inv-icon bad" />
                <h2>Je beheert al een ander bedrijf</h2>
                <p>Een account hoort bij één bedrijf. Gebruik een ander account om {{ $this->invitation->company->name }} te beheren.</p>
            @elseif ($state === 'used')
                <x-filament::icon icon="heroicon-o-check-circle" class="inv-icon bad" />
                <h2>Deze uitnodiging is al gebruikt</h2>
                <p>Heb je hem zelf geaccepteerd? Dan vind je het bedrijf in het menu.</p>
            @elseif ($state === 'expired')
                <x-filament::icon icon="heroicon-o-clock" class="inv-icon bad" />
                <h2>Deze uitnodiging is verlopen</h2>
                <p>Vraag je collega om je opnieuw uit te nodigen.</p>
            @else
                <x-filament::icon icon="heroicon-o-x-circle" class="inv-icon bad" />
                <h2>Deze uitnodiging bestaat niet</h2>
                <p>Controleer of je de hele link uit de e-mail hebt gebruikt.</p>
            @endif
        </div>
    </x-filament::section>
</x-filament-panels::page>
