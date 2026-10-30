<x-filament-panels::page>
    {{-- Eigen CSS (voorvoegsel ov-): Filament bevat alleen zijn eigen Tailwind-klassen. Kleuren komen uit Filament. --}}
    <style>
        .ov { display: flex; flex-direction: column; gap: 1.5rem; }
        .ov-card { background: #fff; border: 1px solid var(--gray-200); border-radius: 1rem; box-shadow: 0 1px 2px rgb(0 0 0 / 0.04); }
        .dark .ov-card { background: var(--gray-900); border-color: rgb(255 255 255 / 0.1); }
        .ov-muted { color: var(--gray-500); }
        .dark .ov-muted { color: var(--gray-400); }
        .ov-label { margin: 0 0 1rem; font-size: 0.8rem; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: var(--gray-500); }
        .dark .ov-label { color: var(--gray-400); }

        /* Bedrijfskaart bovenaan */
        .ov-hero { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1.25rem; padding: 1.5rem 1.75rem; color: #fafafa; }
        /* Altijd donker met een limoen streep, zoals de panelen op de kaart (ook in de lichte stand) */
        .ov-card.ov-hero, .dark .ov-card.ov-hero { background: #18181b; border: 1px solid #27272a; box-shadow: inset 4px 0 0 #c8f169; }
        .ov-hero h2 { margin: 0; font-size: 1.6rem; font-weight: 700; letter-spacing: -0.01em; }
        .ov-hero p { margin: 0.35rem 0 0; color: #a1a1aa; font-size: 0.95rem; }
        .ov-hero-actions { display: flex; flex-wrap: wrap; gap: 0.6rem; }
        .ov-hero a.ov-btn { display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.6rem 1rem; border-radius: 0.6rem; font-size: 0.9rem; font-weight: 600; text-decoration: none; }
        .ov-btn-light { background: #c8f169; color: #141414; }
        .ov-btn-light:hover { filter: brightness(1.06); }
        .ov-btn-ghost { background: rgb(255 255 255 / 0.06); color: #fafafa; box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.12); }
        .ov-btn-ghost:hover { background: rgb(255 255 255 / 0.12); }
        .ov-btn svg { width: 1.05rem; height: 1.05rem; }

        /* Kerncijfers */
        .ov-stats { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); }
        .ov-stat { padding: 1.25rem 1.4rem; }
        .ov-stat-top { display: flex; align-items: center; justify-content: space-between; font-size: 0.875rem; color: var(--gray-500); }
        .dark .ov-stat-top { color: var(--gray-400); }
        .ov-stat-top svg { width: 1.3rem; height: 1.3rem; }
        .ov-stat-value { margin-top: 0.5rem; font-size: 2rem; font-weight: 700; line-height: 1.1; }
        .ov-stat-sub { margin-top: 0.3rem; font-size: 0.82rem; }

        /* Twee kolommen */
        .ov-grid { display: grid; gap: 1.5rem; grid-template-columns: minmax(0, 1fr); align-items: start; }
        @media (min-width: 1100px) { .ov-grid { grid-template-columns: minmax(0, 1fr) 24rem; } }
        .ov-pad { padding: 1.4rem 1.6rem; }
        .ov-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }
        .ov-head .ov-label { margin: 0; }
        .ov-head a { font-size: 0.875rem; font-weight: 600; color: var(--primary-800); }
        .dark .ov-head a { color: var(--primary-400); }

        /* Vacatures */
        .ov-vacancies { margin: 0; padding: 0; list-style: none; }
        .ov-vacancies li { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.9rem 0; }
        .ov-vacancies li + li { border-top: 1px solid var(--gray-100); }
        .dark .ov-vacancies li + li { border-color: rgb(255 255 255 / 0.06); }
        .ov-vac-title { font-weight: 600; }
        .ov-vac-meta { display: flex; flex-wrap: wrap; gap: 0.35rem 0.9rem; margin-top: 0.25rem; font-size: 0.82rem; }
        .ov-vac-meta span { display: inline-flex; align-items: center; gap: 0.3rem; }
        .ov-vac-meta svg { width: 0.95rem; height: 0.95rem; }
        .ov-warn { color: var(--danger-600); } .dark .ov-warn { color: var(--danger-400); }
        .ov-medal { flex-shrink: 0; padding: 0.2rem 0.6rem; border-radius: 0.4rem; font-size: 0.75rem; font-weight: 700; }
        .ov-medal.gold { background: #f2c14e; color: #3a2a00; }
        .ov-medal.silver { background: #cfd6de; color: #1d232a; }
        .ov-medal.none { background: var(--gray-100); color: var(--gray-600); }
        .dark .ov-medal.none { background: var(--gray-800); color: var(--gray-300); }
        .ov-empty { padding: 1.5rem; border: 1px dashed var(--gray-300); border-radius: 0.75rem; text-align: center; }
        .dark .ov-empty { border-color: var(--gray-700); }

        /* Checklist */
        .ov-progress { display: flex; align-items: center; gap: 0.9rem; margin-bottom: 1.1rem; }
        .ov-progress-bar { flex: 1; height: 0.55rem; overflow: hidden; border-radius: 999px; background: var(--gray-100); }
        .dark .ov-progress-bar { background: var(--gray-800); }
        .ov-progress-bar div { height: 100%; border-radius: 999px; background: var(--success-500); }
        .ov-progress strong { font-size: 0.9rem; }
        .ov-check { margin: 0; padding: 0; list-style: none; }
        .ov-check li { display: flex; gap: 0.7rem; padding: 0.6rem 0; }
        .ov-check svg { flex-shrink: 0; width: 1.3rem; height: 1.3rem; margin-top: 0.05rem; }
        .ov-check .done svg { color: var(--success-500); }
        .ov-check .todo svg { color: var(--gray-300); }
        .dark .ov-check .todo svg { color: var(--gray-600); }
        .ov-check .done .ov-check-title { color: var(--gray-500); text-decoration: line-through; }
        .ov-check-title { font-size: 0.9rem; font-weight: 600; }
        .ov-check a.ov-check-title { display: inline-flex; align-items: center; gap: 0.3rem; color: inherit; }
        .ov-check a.ov-check-title svg { width: 0.9rem; height: 0.9rem; }
        .ov-check a.ov-check-title:hover { color: var(--primary-800); }
        .dark .ov-check a.ov-check-title:hover { color: var(--primary-400); }
        .ov-check-hint { font-size: 0.8rem; }

        /* Reviews */
        .ov-review + .ov-review { margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--gray-100); }
        .dark .ov-review + .ov-review { border-color: rgb(255 255 255 / 0.06); }
        .ov-stars { color: #e0a91b; letter-spacing: 0.05em; }
        .ov-review p { margin: 0.25rem 0 0.6rem; font-size: 0.875rem; line-height: 1.5; }
        .ov-keurmerk { display: flex; gap: 0.8rem; padding: 1.1rem 1.25rem; font-size: 0.85rem; line-height: 1.55; }
        .ov-keurmerk svg { flex-shrink: 0; width: 1.6rem; height: 1.6rem; color: #e0a91b; }
    </style>

    @php
        $company = $this->company;
        $vacancies = $this->vacancies;
        $gold = $vacancies->filter(fn ($vacancy) => $vacancy->verificationLevel() === 'gold')->count();
        $silver = $vacancies->filter(fn ($vacancy) => $vacancy->verificationLevel() === 'silver')->count();
        $saved = $vacancies->sum('applications_count');
        $checklist = $this->checklist;
        $done = collect($checklist)->where('done', true)->count();
        $mapUrl = \App\Support\SeoUrls::company($company);
    @endphp

    <div class="ov">
        {{-- BEDRIJF --}}
        <section class="ov-card ov-hero">
            <div>
                <h2>{{ $company->name }}</h2>
                <p>
                    {{ $company->users_count }} {{ $company->users_count === 1 ? 'teamlid' : 'teamleden' }}
                    · {{ $vacancies->count() }} {{ $vacancies->count() === 1 ? 'actieve vacature' : 'actieve vacatures' }}
                    @if ($vacancies->isEmpty()) · nog niet zichtbaar op de kaart @endif
                </p>
            </div>
            <div class="ov-hero-actions">
                <a class="ov-btn ov-btn-light" href="{{ $this->editUrl($this::TAB_VACANCIES) }}">
                    <x-filament::icon icon="heroicon-m-plus" /> Vacature toevoegen
                </a>
                <a class="ov-btn ov-btn-ghost" href="{{ \App\Filament\Company\Pages\Team::getUrl() }}">
                    <x-filament::icon icon="heroicon-m-user-plus" /> Collega uitnodigen
                </a>
                <a class="ov-btn ov-btn-ghost" href="{{ $mapUrl }}" target="_blank" rel="noopener">
                    <x-filament::icon icon="heroicon-m-map" /> Bekijk op de kaart
                </a>
            </div>
        </section>

        {{-- KERNCIJFERS --}}
        <section class="ov-stats">
            <div class="ov-card ov-stat">
                <div class="ov-stat-top">Actieve vacatures <x-filament::icon icon="heroicon-o-briefcase" /></div>
                <div class="ov-stat-value">{{ $vacancies->count() }}</div>
                <div class="ov-stat-sub ov-muted">zichtbaar voor studenten</div>
            </div>
            <div class="ov-card ov-stat">
                <div class="ov-stat-top">Keurmerk <x-filament::icon icon="heroicon-o-check-badge" /></div>
                <div class="ov-stat-value">{{ $gold + $silver }}<span class="ov-muted" style="font-size: 1.1rem;"> / {{ $vacancies->count() }}</span></div>
                <div class="ov-stat-sub ov-muted">{{ $gold }}× goud · {{ $silver }}× zilver</div>
            </div>
            <div class="ov-card ov-stat">
                <div class="ov-stat-top">Beoordeling <x-filament::icon icon="heroicon-o-star" /></div>
                <div class="ov-stat-value">
                    @if ($company->reviews_count)
                        {{ number_format($company->reviews_avg_rating, 1, ',', '') }}<span class="ov-muted" style="font-size: 1.1rem;"> / 5</span>
                    @else
                        —
                    @endif
                </div>
                <div class="ov-stat-sub ov-muted">{{ $company->reviews_count }} {{ $company->reviews_count === 1 ? 'review' : 'reviews' }} van stagiairs</div>
            </div>
            <div class="ov-card ov-stat">
                <div class="ov-stat-top">Bewaard door studenten <x-filament::icon icon="heroicon-o-bookmark" /></div>
                <div class="ov-stat-value">{{ $saved }}</div>
                <div class="ov-stat-sub ov-muted">keer een vacature bewaard</div>
            </div>
            <div class="ov-card ov-stat">
                <div class="ov-stat-top">Sollicitaties via ons <x-filament::icon icon="heroicon-o-paper-airplane" /></div>
                <div class="ov-stat-value">{{ $this->directApplicationsCount }}</div>
                <div class="ov-stat-sub ov-muted"><a href="{{ \App\Filament\Company\Resources\Applications\ApplicationResource::getUrl() }}" style="color: inherit; text-decoration: underline;">Bekijk overzicht</a></div>
            </div>
        </section>

        <div class="ov-grid">
            <div class="ov">
                {{-- VACATURES --}}
                <section class="ov-card ov-pad">
                    <div class="ov-head">
                        <h3 class="ov-label">Jullie vacatures</h3>
                        <a href="{{ $this->editUrl($this::TAB_VACANCIES) }}">Beheren</a>
                    </div>

                    @if ($vacancies->isEmpty())
                        <div class="ov-empty ov-muted">
                            Nog geen actieve vacatures. Voeg er een toe: daarna staan jullie op de kaart.
                        </div>
                    @else
                        <ul class="ov-vacancies">
                            @foreach ($vacancies as $vacancy)
                                @php($level = $vacancy->verificationLevel())
                                <li>
                                    <div>
                                        <div class="ov-vac-title">{{ $vacancy->title }}</div>
                                        <div class="ov-vac-meta ov-muted">
                                            <span>{{ $vacancy->type->label() }}</span>
                                            <span><x-filament::icon icon="heroicon-m-bookmark" /> {{ $vacancy->applications_count }}× bewaard</span>
                                            @if ($vacancy->direct_apply)
                                                <span><x-filament::icon icon="heroicon-m-paper-airplane" /> {{ $vacancy->direct_applications_count }} sollicitaties</span>
                                            @endif
                                            @if (! $vacancy->url)
                                                <span class="ov-warn"><x-filament::icon icon="heroicon-m-link-slash" /> Geen link: geen keurmerk mogelijk</span>
                                            @elseif ($vacancy->linkLooksWrong())
                                                <span class="ov-warn"><x-filament::icon icon="heroicon-m-exclamation-triangle" /> Link lijkt niet meer te werken</span>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="ov-medal {{ $level ?? 'none' }}">
                                        {{ match ($level) { 'gold' => 'Goud', 'silver' => 'Zilver', default => 'Nog niet gecontroleerd' } }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- REVIEWS --}}
                <section class="ov-card ov-pad">
                    <div class="ov-head">
                        <h3 class="ov-label">Reviews zonder reactie</h3>
                        <a href="{{ $this->editUrl($this::TAB_REVIEWS) }}">Alle reviews</a>
                    </div>
                    @forelse ($this->unansweredReviews as $review)
                        <div class="ov-review">
                            <div><span class="ov-stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span> <strong>{{ $review->title }}</strong></div>
                            <p class="ov-muted">{{ \Illuminate\Support\Str::limit($review->body, 160) }}</p>
                            <x-filament::link :href="$this->editUrl($this::TAB_REVIEWS)" icon="heroicon-m-chat-bubble-left-right">Reageren</x-filament::link>
                        </div>
                    @empty
                        <p class="ov-muted" style="margin: 0; font-size: 0.9rem;">Op alle reviews is gereageerd. Goed bezig!</p>
                    @endforelse
                </section>
            </div>

            <div class="ov">
                {{-- PROFIEL COMPLEET --}}
                <section class="ov-card ov-pad">
                    <h3 class="ov-label">Profiel compleet</h3>
                    <div class="ov-progress">
                        <div class="ov-progress-bar"><div style="width: {{ round($done / count($checklist) * 100) }}%"></div></div>
                        <strong>{{ $done }}/{{ count($checklist) }}</strong>
                    </div>
                    <ul class="ov-check">
                        @foreach ($checklist as $item)
                            <li class="{{ $item['done'] ? 'done' : 'todo' }}">
                                <x-filament::icon :icon="$item['done'] ? 'heroicon-s-check-circle' : 'heroicon-o-check-circle'" />
                                <div>
                                    @if ($item['done'])
                                        <div class="ov-check-title">{{ $item['title'] }}</div>
                                    @else
                                        <a class="ov-check-title" href="{{ $item['url'] }}">{{ $item['title'] }} <x-filament::icon icon="heroicon-m-arrow-right" /></a>
                                        <div class="ov-check-hint ov-muted">{{ $item['hint'] }}</div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- KEURMERK-UITLEG --}}
                <section class="ov-card ov-keurmerk">
                    <x-filament::icon icon="heroicon-s-check-badge" />
                    <div>
                        <strong>Hoe krijg je het keurmerk?</strong>
                        <div class="ov-muted">
                            Ons team controleert met de hand of jullie vacatures nog online staan. Recent gecontroleerd
                            = <strong>goud</strong> (14 dagen), daarna <strong>zilver</strong> (30 dagen). Zorg dat elke
                            vacature een werkende link heeft. Verander je de link, dan controleren we opnieuw.
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-filament-panels::page>
