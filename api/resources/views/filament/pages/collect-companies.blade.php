<x-filament-panels::page>
    {{-- Eigen CSS met voorvoegsel cc- (Filament bevat alleen zijn eigen Tailwind-klassen) --}}
    <style>
        .cc { display: flex; flex-direction: column; gap: 1.5rem; }
        .cc-card { background: #fff; border: 1px solid var(--gray-200); border-radius: 0.875rem; box-shadow: 0 1px 2px rgb(0 0 0 / 0.04); padding: 1.25rem 1.5rem; }
        .dark .cc-card { background: var(--gray-900); border-color: rgb(255 255 255 / 0.1); }
        .cc-muted { color: var(--gray-500); font-size: 0.875rem; }
        .dark .cc-muted { color: var(--gray-400); }
        .cc-label { margin: 0 0 0.6rem; font-size: 0.75rem; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: var(--gray-500); }

        .cc-top { display: grid; gap: 1.5rem; grid-template-columns: minmax(0, 1fr); }
        @media (min-width: 1100px) { .cc-top { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); } }
        .cc-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.75rem; }
        .cc-stat strong { display: block; font-size: 1.75rem; font-weight: 700; line-height: 1.1; }
        .cc-stat.today strong { color: var(--primary-600); }
        .dark .cc-stat.today strong { color: var(--primary-400); }
        .cc-urls-actions { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-top: 0.75rem; }

        .cc-grid { display: grid; gap: 1.5rem; grid-template-columns: minmax(0, 1fr); align-items: start; }
        @media (min-width: 1100px) { .cc-grid { grid-template-columns: minmax(0, 1fr) 20rem; } }
        .cc-side { position: sticky; top: 5rem; display: flex; flex-direction: column; gap: 1.25rem; }
        .cc-host { font-size: 1.25rem; font-weight: 700; word-break: break-all; }
        .cc-found { display: flex; flex-direction: column; gap: 0.4rem; margin: 0; padding: 0; list-style: none; font-size: 0.875rem; }
        .cc-found li { display: flex; align-items: center; gap: 0.5rem; }
        .cc-found svg { width: 1.1rem; height: 1.1rem; flex-shrink: 0; }
        .cc-yes { color: var(--success-600); } .dark .cc-yes { color: var(--success-400); }
        .cc-no { color: var(--gray-400); }
        .cc-buttons { display: flex; flex-direction: column; gap: 0.5rem; }
        .cc-buttons .fi-btn { width: 100%; justify-content: center; }
        .cc-row { display: flex; gap: 0.5rem; }
        .cc-row .fi-btn { flex: 1; }

        .cc-empty { text-align: center; padding: 3rem 1.5rem; }
        .cc-empty-icon { font-size: 2.5rem; }
        .cc-list { margin: 0; padding: 0; list-style: none; font-size: 0.875rem; }
        .cc-list li { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.5rem 0; }
        .cc-list li + li { border-top: 1px solid var(--gray-100); }
        .dark .cc-list li + li { border-color: rgb(255 255 255 / 0.06); }
        .cc-spin { display: inline-block; width: 0.8rem; height: 0.8rem; border: 2px solid var(--gray-300); border-top-color: var(--primary-500); border-radius: 999px; animation: cc-spin 0.8s linear infinite; }
        @keyframes cc-spin { to { transform: rotate(360deg); } }

        /* Feestje als een bedrijf online staat */
        .cc-party { position: fixed; inset: 0; z-index: 60; pointer-events: none; display: grid; place-items: center; }
        .cc-party canvas { position: absolute; inset: 0; width: 100%; height: 100%; }
        .cc-banner { position: relative; padding: 1.25rem 2rem; border-radius: 1rem; background: var(--primary-500); color: #141414; text-align: center;
            box-shadow: 0 20px 60px rgb(0 0 0 / 0.35); animation: cc-pop 2.6s cubic-bezier(.2,1.4,.4,1) forwards; }
        .cc-banner strong { display: block; font-size: 1.6rem; font-weight: 800; }
        .cc-banner span { font-size: 1rem; font-weight: 600; }
        @keyframes cc-pop { 0% { transform: scale(0.4); opacity: 0; } 12% { transform: scale(1.08); opacity: 1; } 20% { transform: scale(1); }
            80% { transform: scale(1); opacity: 1; } 100% { transform: scale(0.9) translateY(-20px); opacity: 0; } }
    </style>

    <div class="cc" @if ($this->stats['pending'] > 0) wire:poll.5s="refreshQueue" @endif>
        <div class="cc-top">
            <div class="cc-card">
                <p class="cc-label">Websites insturen</p>
                <form wire:submit="submitUrls">
                    {{ $this->urlsForm }}
                    <div class="cc-urls-actions">
                        <span class="cc-muted">Eén per regel. De server haalt op de achtergrond zoveel mogelijk gegevens op.</span>
                        <x-filament::button type="submit" icon="heroicon-o-paper-airplane">Insturen</x-filament::button>
                    </div>
                </form>
            </div>

            <div class="cc-card">
                <p class="cc-label">Voortgang</p>
                <div class="cc-stats">
                    <div class="cc-stat today"><strong>{{ $this->stats['today'] }}</strong><span class="cc-muted">vandaag online</span></div>
                    <div class="cc-stat"><strong>{{ $this->stats['total'] }}</strong><span class="cc-muted">bedrijven totaal</span></div>
                    <div class="cc-stat"><strong>{{ $this->stats['ready'] }}</strong><span class="cc-muted">te controleren</span></div>
                    <div class="cc-stat"><strong>{{ $this->stats['pending'] }}</strong><span class="cc-muted">bezig met ophalen</span></div>
                </div>
            </div>
        </div>

        @if ($this->lead)
            <div class="cc-grid">
                <div class="cc-card">
                    <form wire:submit="approve">
                        {{ $this->form }}
                    </form>
                </div>

                <div class="cc-side">
                    <div class="cc-card">
                        <p class="cc-label">Gevonden op</p>
                        <div class="cc-host">{{ $this->lead->host }}</div>
                        <ul class="cc-found" style="margin-top: 0.9rem">
                            @foreach ($this->foundList($this->lead) as [$ok, $label])
                                <li class="{{ $ok ? 'cc-yes' : 'cc-no' }}">
                                    @svg($ok ? 'heroicon-o-check-circle' : 'heroicon-o-minus-circle')
                                    {{ $label }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="cc-card cc-buttons">
                        <x-filament::button tag="a" :href="$this->lead->data['website'] ?? $this->lead->url" target="_blank" color="gray" icon="heroicon-o-globe-alt">
                            Website openen
                        </x-filament::button>
                        @if (filled($this->data['careers_url'] ?? null))
                            <x-filament::button tag="a" :href="$this->data['careers_url']" target="_blank" color="gray" icon="heroicon-o-briefcase">
                                Werken-bij openen
                            </x-filament::button>
                        @endif
                    </div>

                    <div class="cc-card cc-buttons">
                        <x-filament::button wire:click="approve" size="lg" icon="heroicon-o-rocket-launch">Online zetten</x-filament::button>
                        <div class="cc-row">
                            <x-filament::button wire:click="later" color="gray" icon="heroicon-o-clock">Later</x-filament::button>
                            <x-filament::button wire:click="reject" color="danger" outlined icon="heroicon-o-x-mark">Niet toevoegen</x-filament::button>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="cc-card cc-empty">
                <div class="cc-empty-icon">{{ $this->stats['pending'] > 0 ? '⏳' : '🎯' }}</div>
                <p style="font-weight: 600; margin-top: 0.5rem">
                    {{ $this->stats['pending'] > 0 ? 'Even geduld, de server is websites aan het ophalen…' : 'Niets meer te controleren' }}
                </p>
                <p class="cc-muted">
                    {{ $this->stats['pending'] > 0 ? 'Het eerste bedrijf verschijnt hier vanzelf.' : 'Stuur hierboven nieuwe websites in.' }}
                </p>
            </div>
        @endif

        @if ($this->pending->isNotEmpty() || $this->failed->isNotEmpty() || $this->alreadyListed->isNotEmpty())
            <div class="cc-top">
                @if ($this->pending->isNotEmpty())
                    <div class="cc-card">
                        <p class="cc-label">Bezig met ophalen</p>
                        <ul class="cc-list">
                            @foreach ($this->pending as $item)
                                <li><span>{{ $item->host }}</span><span class="cc-spin"></span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($this->alreadyListed->isNotEmpty())
                    <div class="cc-card">
                        <p class="cc-label">Overgeslagen: staat al op de kaart</p>
                        <ul class="cc-list">
                            @foreach ($this->alreadyListed as $item)
                                <li>
                                    <span>{{ $item->host }}</span>
                                    <x-filament::link :href="\App\Filament\Resources\Companies\CompanyResource::getUrl('edit', ['record' => $item->company_id])" size="sm">
                                        {{ $item->company?->name ?? 'Bekijken' }}
                                    </x-filament::link>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if ($this->failed->isNotEmpty())
                    <div class="cc-card">
                        <p class="cc-label">Ophalen mislukt</p>
                        <ul class="cc-list">
                            @foreach ($this->failed as $item)
                                <li>
                                    <span>{{ $item->host }} <span class="cc-muted">· {{ $item->error }}</span></span>
                                    <span class="cc-row">
                                        <x-filament::link wire:click="retry({{ $item->id }})" tag="button" size="sm">Opnieuw</x-filament::link>
                                        <x-filament::link wire:click="forget({{ $item->id }})" tag="button" size="sm" color="gray">Weg</x-filament::link>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif
    </div>

    @script
    <script>
        const cheers = ['Lekker bezig!', 'Weer eentje!', 'Top!', 'Die staat!', 'Knap werk!', 'Hop, online!'];

        $wire.on('company-online', ({ name, today }) => {
            const party = document.createElement('div');
            party.className = 'cc-party';
            const canvas = document.createElement('canvas');
            const banner = document.createElement('div');
            banner.className = 'cc-banner';
            const milestone = [5, 10, 25, 50, 100].includes(today) ? `🏆 ${today} vandaag!` : `${cheers[Math.floor(Math.random() * cheers.length)]} #${today} vandaag`;
            banner.innerHTML = `<strong></strong><span></span>`;
            banner.querySelector('strong').textContent = `🎉 ${name} staat online`;
            banner.querySelector('span').textContent = milestone;
            party.append(canvas, banner);
            document.body.append(party);

            // Confetti: een paar honderd snippers die vanaf twee kanten omhoog schieten en weer vallen
            const ctx = canvas.getContext('2d');
            const scale = window.devicePixelRatio || 1;
            canvas.width = innerWidth * scale;
            canvas.height = innerHeight * scale;
            ctx.scale(scale, scale);
            const colors = ['#f5b301', '#22c55e', '#3b82f6', '#ec4899', '#a855f7', '#f97316'];
            const pieces = Array.from({ length: 220 }, (_, i) => {
                const left = i % 2 === 0;
                return {
                    x: left ? 0 : innerWidth, y: innerHeight * 0.75,
                    vx: (left ? 1 : -1) * (4 + Math.random() * 9), vy: -(9 + Math.random() * 12),
                    size: 5 + Math.random() * 7, color: colors[i % colors.length],
                    angle: Math.random() * Math.PI, spin: (Math.random() - 0.5) * 0.4,
                };
            });
            const start = performance.now();
            (function frame(now) {
                const t = now - start;
                ctx.clearRect(0, 0, innerWidth, innerHeight);
                for (const p of pieces) {
                    p.vy += 0.35; p.vx *= 0.99; p.x += p.vx; p.y += p.vy; p.angle += p.spin;
                    ctx.save();
                    ctx.globalAlpha = Math.max(0, 1 - t / 2600);
                    ctx.translate(p.x, p.y); ctx.rotate(p.angle);
                    ctx.fillStyle = p.color;
                    ctx.fillRect(-p.size / 2, -p.size / 4, p.size, p.size / 2);
                    ctx.restore();
                }
                if (t < 2600) requestAnimationFrame(frame); else party.remove();
            })(start);
        });
    </script>
    @endscript
</x-filament-panels::page>
