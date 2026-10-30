<x-mail::message>
# Je sollicitatie is verstuurd

Hoi {{ \Illuminate\Support\Str::before($student->name, ' ') }},

Je sollicitatie op **{{ $vacancy->title }}** bij **{{ $vacancy->company->name }}** is verstuurd.
Het bedrijf reageert rechtstreeks per e-mail naar {{ $student->email }}.

@if (count($sent))
Meegestuurd: {{ implode(', ', $sent) }}.
@endif

In **Mijn stages** staat deze vacature nu op "Gesolliciteerd". Daar kun je ook notities bijhouden.

<x-mail::button :url="\App\Support\SeoUrls::vacancy($vacancy)">
Bekijk de vacature
</x-mail::button>

Succes!<br>
het team van developer-stage.nl
</x-mail::message>
