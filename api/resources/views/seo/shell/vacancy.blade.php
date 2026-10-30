<main style="max-width: 720px; margin: 40px auto; padding: 0 20px; font-family: system-ui, sans-serif;">
    <h1>{{ $vacancy->title }}</h1>
    <p>
        {{ $vacancy->type->label() }} bij <a href="{{ \App\Support\SeoUrls::company($vacancy->company) }}">{{ $vacancy->company->name }}</a>
        in {{ $locations->pluck('city')->unique()->join(', ') }}
    </p>
    @if ($vacancy->description)
        <p style="white-space: pre-line;">{{ $vacancy->description }}</p>
    @endif

    <ul>
        @if ($vacancy->levels->isNotEmpty())
            <li>Opleidingsniveau: {{ $vacancy->levels->pluck('name')->join(', ') }}</li>
        @endif
        @if ($vacancy->tags->isNotEmpty())
            <li>Technieken: {{ $vacancy->tags->pluck('name')->join(', ') }}</li>
        @endif
        <li>Werkvorm: {{ $vacancy->work_mode->label() }}</li>
        <li>Stagevergoeding: {{ $vacancy->allowance ? '€ '.$vacancy->allowance.' per maand' : 'niet vermeld' }}</li>
        @if ($vacancy->start_periods)
            <li>Start: {{ collect($vacancy->start_periods)->map(fn ($period) => \App\Models\Vacancy::START_PERIODS[$period] ?? $period)->join(' of ') }}</li>
        @endif
        @if ($vacancy->isVerified())
            <li>Handmatig gecontroleerd op {{ $vacancy->verified_at->translatedFormat('j F Y') }}</li>
        @endif
    </ul>
</main>
