<x-filament-panels::page>
    <style>
        .tm-list { margin: 0; padding: 0; list-style: none; }
        .tm-list li { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.75rem 0; }
        .tm-list li + li { border-top: 1px solid var(--gray-100); }
        .dark .tm-list li + li { border-color: rgb(255 255 255 / 0.06); }
        .tm-email { font-weight: 600; }
        .tm-meta { font-size: 0.8rem; color: var(--gray-500); }
        .tm-actions { display: flex; gap: 0.5rem; flex-shrink: 0; }
        .tm-empty { margin: 0; font-size: 0.875rem; color: var(--gray-500); }
    </style>

    {{ $this->table }}

    <x-filament::section icon="heroicon-o-envelope" heading="Openstaande uitnodigingen">
        @if ($this->invitations->isEmpty())
            <p class="tm-empty">Geen openstaande uitnodigingen. Nodig een collega uit met de knop rechtsboven.</p>
        @else
            <ul class="tm-list">
                @foreach ($this->invitations as $invitation)
                    <li wire:key="invitation-{{ $invitation->id }}">
                        <div>
                            <div class="tm-email">{{ $invitation->email }}</div>
                            <div class="tm-meta">
                                Uitgenodigd door {{ $invitation->inviter?->name ?? 'onbekend' }}
                                · {{ $invitation->updated_at->diffForHumans() }}
                                · verloopt {{ $invitation->expires_at->diffForHumans() }}
                            </div>
                        </div>
                        <div class="tm-actions">
                            <x-filament::button size="sm" color="gray" icon="heroicon-m-arrow-path" wire:click="resend({{ $invitation->id }})">
                                Opnieuw sturen
                            </x-filament::button>
                            <x-filament::button size="sm" color="danger" outlined icon="heroicon-m-x-mark"
                                wire:click="revoke({{ $invitation->id }})"
                                wire:confirm="Uitnodiging voor {{ $invitation->email }} intrekken?">
                                Intrekken
                            </x-filament::button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-panels::page>
