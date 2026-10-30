<x-mail::message>
# {{ $vacancies->count() === 1 ? 'Een nieuwe stage' : $vacancies->count().' nieuwe stages' }} voor je alert

Hoi {{ \Illuminate\Support\Str::before($alert->user->name, ' ') }},

Er {{ $vacancies->count() === 1 ? 'staat een nieuwe vacature' : 'staan nieuwe vacatures' }} op developer-stage.nl die
{{ $vacancies->count() === 1 ? 'past' : 'passen' }} bij je alert **{{ $alert->name }}** ({{ $alert->summary() }}).

@foreach ($vacancies as $vacancy)
**[{{ $vacancy->title }}]({{ \App\Support\SeoUrls::vacancy($vacancy) }})**<br>
{{ $vacancy->company->name }} · {{ ($vacancy->addresses->isNotEmpty() ? $vacancy->addresses : $vacancy->company->addresses)->pluck('city')->unique()->join(', ') }} · {{ $vacancy->type->label() }}{{ $vacancy->allowance ? ' · € '.$vacancy->allowance.' p/m' : '' }}@if ($vacancy->verificationLevel() === 'gold') · ✓ goud gecontroleerd @endif


@endforeach

<x-mail::button :url="\App\Support\SeoUrls::base().'/'">
Bekijk op de kaart
</x-mail::button>

Succes met zoeken!<br>
het team van developer-stage.nl

<x-mail::subcopy>
Je krijgt deze mail omdat je een stage-alert hebt aangezet. [Afmelden voor deze alert]({{ $alert->unsubscribeUrl() }})
</x-mail::subcopy>
</x-mail::message>
