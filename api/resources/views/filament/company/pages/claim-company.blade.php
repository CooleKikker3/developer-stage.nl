<x-filament-panels::page>
    @if ($claim = $this->pendingClaim)
        <x-filament::section icon="heroicon-o-clock" icon-color="warning">
            <x-slot name="heading">Je aanvraag is in behandeling</x-slot>
            <p class="text-sm">
                Je hebt <strong>{{ $claim->company_name }}</strong> geclaimd
                op {{ $claim->created_at->translatedFormat('j F Y') }}. Een beheerder controleert je aanvraag.
                Daarna kun je hier het bedrijfsprofiel, de vestigingen en de vacatures beheren.
            </p>
        </x-filament::section>
    @else
        @if ($rejected = $this->rejectedClaim)
            <x-filament::section icon="heroicon-o-x-circle" icon-color="danger">
                <x-slot name="heading">Je vorige aanvraag is afgewezen</x-slot>
                <p class="text-sm">
                    De claim voor {{ $rejected->company_name }} is niet goedgekeurd. Klopt dat niet?
                    Dien een nieuwe aanvraag in met een toelichting, bijvoorbeeld vanaf een e-mailadres van het bedrijf.
                </p>
            </x-filament::section>
        @endif

        <x-filament::section>
            <x-slot name="description">
                Beheer je bedrijf zelf op developer-stage.nl: houd je vacatures actueel en reageer op
                ervaringen van stagiairs. Gebruik je een e-mailadres van het bedrijf (bijv. naam@jullie-bedrijf.nl),
                dan ben je meteen binnen. Anders controleert een beheerder je aanvraag.
            </x-slot>

            <form wire:submit="submit" class="space-y-6">
                {{ $this->form }}

                {{ $this->submitAction }}
            </form>
        </x-filament::section>
    @endif
</x-filament-panels::page>
