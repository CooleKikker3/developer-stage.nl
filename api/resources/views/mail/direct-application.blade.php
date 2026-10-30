<x-mail::message>
# Nieuwe sollicitatie

**{{ $student->name }}** solliciteert op **{{ $vacancy->title }}** via developer-stage.nl.

<x-mail::panel>
**Naam:** {{ $student->name }}<br>
**E-mail:** {{ $student->email }}
@foreach ($shortFields as $label => $value)
<br>**{{ $label }}:** {{ $value }}
@endforeach
</x-mail::panel>

@foreach ($longFields as $label => $value)
## {{ $label }}

{!! nl2br(e($value)) !!}

@endforeach
@if ($attachmentNames->isNotEmpty())
**Bijlagen:** {{ $attachmentNames->join(', ') }}
@endif

Wil je reageren? **Beantwoord deze e-mail**, dan komt je bericht direct bij {{ \Illuminate\Support\Str::before($student->name, ' ') }} terecht.

Groeten,<br>
het team van developer-stage.nl

<x-mail::subcopy>
Je ontvangt deze e-mail omdat bij deze vacature "direct solliciteren" aanstaat. Uitzetten of het e-mailadres
wijzigen doe je in het bedrijfsportaal: Mijn bedrijf, tabblad Vacatures. developer-stage.nl bewaart geen
CV's of brieven; deze e-mail is het enige exemplaar.
</x-mail::subcopy>
</x-mail::message>
