<x-filament-panels::page>
    {{--
        Eigen CSS (met het voorvoegsel vq-): Filament bevat alleen de Tailwind-klassen die het zelf gebruikt,
        dus losse utility-klassen werken hier niet. Kleuren komen uit Filament, zodat licht/donker klopt.
    --}}
    <style>
        .vq { display: flex; flex-direction: column; gap: 1.5rem; }
        .vq-card { background: #fff; border: 1px solid var(--gray-200); border-radius: 0.875rem; box-shadow: 0 1px 2px rgb(0 0 0 / 0.04); }
        .dark .vq-card { background: var(--gray-900); border-color: rgb(255 255 255 / 0.1); }
        .vq-muted { color: var(--gray-500); }
        .dark .vq-muted { color: var(--gray-400); }
        .vq-label { margin: 0 0 0.6rem; font-size: 0.75rem; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: var(--gray-500); }
        .dark .vq-label { color: var(--gray-400); }

        /* Voortgang */
        .vq-progress { padding: 1.25rem 1.5rem; }
        .vq-progress-top { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 0.5rem 1.5rem; }
        .vq-progress-title { font-size: 1rem; font-weight: 600; }
        .vq-legend { display: flex; flex-wrap: wrap; gap: 0.5rem 1.25rem; font-size: 0.875rem; }
        .vq-legend span { display: inline-flex; align-items: center; gap: 0.4rem; }
        .vq-dot { width: 0.65rem; height: 0.65rem; border-radius: 999px; display: inline-block; }
        .vq-gold { background: #e0a91b; }
        .vq-silver { background: #9aa5b1; }
        .vq-none { background: var(--gray-300); }
        .dark .vq-none { background: var(--gray-700); }
        .vq-bar { display: flex; height: 0.6rem; margin-top: 0.9rem; overflow: hidden; border-radius: 999px; background: var(--gray-100); }
        .dark .vq-bar { background: var(--gray-800); }

        /* Twee kolommen: vacature links, controle rechts */
        .vq-grid { display: grid; gap: 1.5rem; grid-template-columns: minmax(0, 1fr); align-items: start; }
        @media (min-width: 1100px) { .vq-grid { grid-template-columns: minmax(0, 1fr) 22rem; } }

        .vq-head { padding: 1.5rem 1.75rem 1.25rem; border-bottom: 1px solid var(--gray-200); }
        .dark .vq-head { border-color: rgb(255 255 255 / 0.1); }
        .vq-company { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.875rem; font-weight: 600; color: var(--primary-800); }
        .dark .vq-company { color: var(--primary-400); }
        .vq-company:hover { text-decoration: underline; }
        .vq-title { margin: 0.35rem 0 0.9rem; font-size: 1.6rem; line-height: 1.25; font-weight: 700; letter-spacing: -0.01em; }
        .vq-chips { display: flex; flex-wrap: wrap; gap: 0.5rem; }

        .vq-section { padding: 1.25rem 1.75rem; }
        .vq-section + .vq-section { border-top: 1px solid var(--gray-200); }
        .dark .vq-section + .vq-section { border-color: rgb(255 255 255 / 0.1); }
        .vq-text { max-width: 70ch; font-size: 0.975rem; line-height: 1.7; white-space: pre-line; }
        .vq-empty { padding: 0.9rem 1rem; border: 1px dashed var(--gray-300); border-radius: 0.6rem; font-size: 0.9rem; }
        .dark .vq-empty { border-color: var(--gray-700); }

        .vq-details { display: grid; grid-template-columns: max-content 1fr; gap: 0.6rem 1.5rem; margin: 0; font-size: 0.9rem; }
        .vq-details dt { color: var(--gray-500); }
        .dark .vq-details dt { color: var(--gray-400); }
        .vq-details dd { margin: 0; display: flex; flex-wrap: wrap; gap: 0.35rem; }

        /* Controle-kolom */
        .vq-side { padding: 1.25rem; position: sticky; top: 5rem; }
        .vq-step { display: flex; align-items: center; gap: 0.6rem; margin: 0 0 0.75rem; font-size: 0.95rem; font-weight: 600; }
        .vq-step-nr { display: grid; place-items: center; width: 1.6rem; height: 1.6rem; border-radius: 999px; background: var(--primary-500); color: #141414; font-size: 0.8rem; }
        .vq-block + .vq-block { margin-top: 1.4rem; padding-top: 1.4rem; border-top: 1px solid var(--gray-200); }
        .dark .vq-block + .vq-block { border-color: rgb(255 255 255 / 0.1); }
        .vq-url { margin: 0.6rem 0 0; font-family: ui-monospace, monospace; font-size: 0.75rem; word-break: break-all; }
        .vq-redirect { margin: 0.5rem 0 0; font-size: 0.8rem; color: var(--warning-600); word-break: break-all; }
        .dark .vq-redirect { color: var(--warning-400); }
        .vq-open .fi-btn { width: 100%; justify-content: center; }

        .vq-reasons { display: flex; flex-direction: column; gap: 0.6rem; margin: 0; padding: 0; list-style: none; font-size: 0.85rem; line-height: 1.4; }
        .vq-reasons li { display: flex; gap: 0.55rem; }
        .vq-reasons svg { flex-shrink: 0; width: 1.1rem; height: 1.1rem; margin-top: 0.05rem; }
        .vq-c-danger { color: var(--danger-600); } .dark .vq-c-danger { color: var(--danger-400); }
        .vq-c-warning { color: var(--warning-600); } .dark .vq-c-warning { color: var(--warning-400); }
        .vq-c-success { color: var(--success-600); } .dark .vq-c-success { color: var(--success-400); }
        .vq-c-gray { color: var(--gray-500); } .dark .vq-c-gray { color: var(--gray-400); }

        .vq-actions { display: flex; flex-direction: column; gap: 0.6rem; }
        .vq-actions .fi-btn { width: 100%; justify-content: center; }
        .vq-hint { margin: 0.75rem 0 0; font-size: 0.75rem; line-height: 1.5; text-align: center; }

        /* Wachtrij */
        .vq-queue { padding: 1.25rem 1.5rem; }
        .vq-queue ol { margin: 0; padding: 0; list-style: none; }
        .vq-queue li { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.65rem 0; font-size: 0.9rem; }
        .vq-queue li + li { border-top: 1px solid var(--gray-100); }
        .dark .vq-queue li + li { border-color: rgb(255 255 255 / 0.06); }
        .vq-queue-title { font-weight: 600; }

        .vq-done { padding: 3rem 1.5rem; text-align: center; }
        .vq-done svg { width: 3rem; height: 3rem; margin: 0 auto 0.75rem; color: var(--success-500); }
    </style>

    @php
        $vacancy = $this->vacancy;
        $stats = $this->stats;
        $percent = fn (int $n) => $stats['active'] ? round($n / $stats['active'] * 100, 1) : 0;
    @endphp

    <div class="vq">
        {{-- VOORTGANG --}}
        <section class="vq-card vq-progress">
            <div class="vq-progress-top">
                <div>
                    <div class="vq-progress-title">
                        {{ $stats['gold'] }} van {{ $stats['active'] }} actieve vacatures hebben een gouden keurmerk
                    </div>
                    <div class="vq-muted" style="font-size: 0.85rem; margin-top: 0.2rem;">
                        Goud = in de laatste {{ \App\Models\Vacancy::GOLD_DAYS }} dagen gecontroleerd,
                        zilver = in de laatste {{ \App\Models\Vacancy::SILVER_DAYS }} dagen.
                    </div>
                </div>
                <div class="vq-legend">
                    <span><i class="vq-dot vq-gold"></i> Goud {{ $stats['gold'] }}</span>
                    <span><i class="vq-dot vq-silver"></i> Zilver {{ $stats['silver'] }}</span>
                    <span><i class="vq-dot vq-none"></i> Geen keurmerk {{ $stats['none'] }}</span>
                </div>
            </div>
            <div class="vq-bar" role="img" aria-label="{{ $stats['gold'] }} goud, {{ $stats['silver'] }} zilver, {{ $stats['none'] }} zonder keurmerk">
                <div class="vq-gold" style="width: {{ $percent($stats['gold']) }}%"></div>
                <div class="vq-silver" style="width: {{ $percent($stats['silver']) }}%"></div>
            </div>
        </section>

        @if (! $vacancy)
            {{-- KLAAR --}}
            <section class="vq-card vq-done">
                <x-filament::icon icon="heroicon-o-check-badge" />
                <h2 class="vq-title" style="margin-bottom: 0.4rem;">Alles gecontroleerd</h2>
                <p class="vq-muted">
                    Er staan geen actieve vacatures meer in de wachtrij
                    @if (count($this->skipped)) (behalve de {{ count($this->skipped) }} die je hebt overgeslagen) @endif.
                </p>
            </section>
        @else
            <div class="vq-grid">
                {{-- DE VACATURE --}}
                <article class="vq-card">
                    <header class="vq-head">
                        <a class="vq-company" href="{{ \App\Filament\Resources\Companies\CompanyResource::getUrl('edit', ['record' => $vacancy->company]) }}">
                            {{ $vacancy->company->name }}
                            <x-filament::icon icon="heroicon-m-arrow-up-right" style="width: 0.9rem; height: 0.9rem;" />
                        </a>
                        <h2 class="vq-title">{{ $vacancy->title }}</h2>
                        <div class="vq-chips">
                            <x-filament::badge :color="$vacancy->type === \App\Enums\VacancyType::Graduation ? 'warning' : 'info'">
                                {{ $vacancy->type->label() }}
                            </x-filament::badge>
                            <x-filament::badge color="gray" icon="heroicon-m-users">
                                {{ $vacancy->places }} {{ $vacancy->places === 1 ? 'plek' : 'plekken' }}
                            </x-filament::badge>
                            <x-filament::badge color="gray" icon="heroicon-m-computer-desktop">{{ $vacancy->work_mode->label() }}</x-filament::badge>
                            <x-filament::badge color="gray" icon="heroicon-m-banknotes">
                                {{ $vacancy->allowance ? '€ '.$vacancy->allowance.' p/m' : 'Geen vergoeding' }}
                            </x-filament::badge>
                        </div>
                    </header>

                    <section class="vq-section">
                        <h3 class="vq-label">Vacaturetekst</h3>
                        @if ($vacancy->description)
                            <div class="vq-text">{{ $vacancy->description }}</div>
                        @else
                            <div class="vq-empty vq-muted">
                                Bij deze vacature staat nog geen omschrijving. Vergelijk dan vooral de titel met wat er op de website staat.
                            </div>
                        @endif
                    </section>

                    <section class="vq-section">
                        <h3 class="vq-label">Details</h3>
                        <dl class="vq-details">
                            <dt>Vestiging(en)</dt>
                            <dd>{{ $vacancy->addresses->map->label()->join(' · ') ?: '—' }}</dd>

                            <dt>Niveau</dt>
                            <dd>
                                @forelse ($vacancy->levels as $level)
                                    <x-filament::badge color="gray" size="sm">{{ $level->name }}</x-filament::badge>
                                @empty
                                    —
                                @endforelse
                            </dd>

                            <dt>Start</dt>
                            <dd>{{ collect($vacancy->start_periods)->map(fn ($period) => \App\Models\Vacancy::START_PERIODS[$period] ?? $period)->join(' of ') ?: '—' }}</dd>

                            <dt>Technieken</dt>
                            <dd>
                                @forelse ($vacancy->tags as $tag)
                                    <x-filament::badge color="gray" size="sm">{{ $tag->name }}</x-filament::badge>
                                @empty
                                    —
                                @endforelse
                            </dd>

                            <dt>Op de site sinds</dt>
                            <dd>{{ $vacancy->created_at->translatedFormat('j F Y') }}</dd>
                        </dl>
                    </section>
                </article>

                {{-- DE CONTROLE --}}
                <aside class="vq-card vq-side">
                    <div class="vq-block">
                        <p class="vq-step"><span class="vq-step-nr">1</span> Open de vacature</p>
                        @if ($vacancy->url)
                            <div class="vq-open">
                                <x-filament::button tag="a" :href="$vacancy->url" target="_blank" rel="noopener" icon="heroicon-m-arrow-top-right-on-square" size="lg">
                                    Open op de website
                                </x-filament::button>
                            </div>
                            <p class="vq-url vq-muted">{{ $vacancy->url }}</p>
                            @if ($vacancy->link_status === 'redirected')
                                <p class="vq-redirect">Stuurt door naar: {{ $vacancy->link_detail }}</p>
                            @endif
                        @else
                            <p class="vq-redirect" style="margin-top: 0;">
                                Deze vacature heeft geen link. Zoek hem op de website van het bedrijf
                                @if ($vacancy->company->website)
                                    (<x-filament::link :href="$vacancy->company->website" target="_blank">{{ $vacancy->company->website }}</x-filament::link>)
                                @endif
                                en voeg de link toe bij het bedrijf.
                            </p>
                        @endif
                    </div>

                    <div class="vq-block">
                        <p class="vq-step"><span class="vq-step-nr">2</span> Signalen</p>
                        <ul class="vq-reasons">
                            @foreach ($this->reasons($vacancy) as [$color, $icon, $text])
                                <li class="vq-c-{{ $color }}">
                                    <x-filament::icon :icon="$icon" />
                                    <span>{{ $text }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="vq-block">
                        <p class="vq-step"><span class="vq-step-nr">3</span> Staat hij er nog?</p>
                        <div class="vq-actions">
                            {{ $this->stillExistsAction }}
                            {{ $this->goneAction }}
                            {{ $this->skipAction }}
                        </div>
                        <p class="vq-hint vq-muted">
                            "Bestaat niet meer" haalt de vacature van de kaart. Terugzetten kan bij het bedrijf onder Vacatures.
                        </p>
                    </div>
                </aside>
            </div>

            {{-- HIERNA --}}
            @if ($this->upcoming->isNotEmpty())
                <section class="vq-card vq-queue">
                    <h3 class="vq-label">Hierna in de wachtrij</h3>
                    <ol>
                        @foreach ($this->upcoming as $next)
                            <li>
                                <span>
                                    <span class="vq-queue-title">{{ $next->title }}</span>
                                    <span class="vq-muted"> · {{ $next->company->name }}</span>
                                </span>
                                @if ($next->gone_reports_count)
                                    <x-filament::badge color="danger" size="sm">Gemeld</x-filament::badge>
                                @elseif ($next->link_status === 'broken')
                                    <x-filament::badge color="danger" size="sm">Link werkt niet</x-filament::badge>
                                @elseif ($next->link_status === 'redirected')
                                    <x-filament::badge color="warning" size="sm">Doorgestuurd</x-filament::badge>
                                @elseif (! $next->verified_at)
                                    <x-filament::badge color="warning" size="sm">Nooit gecontroleerd</x-filament::badge>
                                @else
                                    <x-filament::badge color="gray" size="sm">{{ $next->verified_at->diffForHumans() }}</x-filament::badge>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        @endif
    </div>
</x-filament-panels::page>
