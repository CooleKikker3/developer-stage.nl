@php($euro = fn ($amount) => '€ '.number_format($amount, 2, ',', '.'))
<x-mail::message>
# Bedankt voor je aankoop

Hoi {{ \Illuminate\Support\Str::before($payment->user->name, ' ') }},

Je betaling is gelukt. {{ $payment->product === 'checks' ? 'Je extra checks staan meteen in je account.' : 'Je Stagepas is meteen actief.' }}

<x-mail::table>
| | |
|:--|--:|
| {{ $product }} | {{ $euro($excl) }} |
| Btw {{ (int) (config('site.vat_rate') * 100) }}% | {{ $euro($vat) }} |
| **Totaal** | **{{ $euro($total) }}** |
</x-mail::table>

Datum: {{ ($payment->paid_at ?? now())->translatedFormat('j F Y, H:i') }}<br>
@if ($payment->mollie_id)
Betalingskenmerk: {{ $payment->mollie_id }}<br>
@endif
@if ($payment->withdrawal_waived_at)
Je hebt ingestemd met directe levering. Daarmee heb je afstand gedaan van je herroepingsrecht voor deze digitale dienst.
@endif

<x-mail::button :url="\App\Support\SeoUrls::base().'/'">
Naar de kaart
</x-mail::button>

Succes met je stage!<br>
het team van developer-stage.nl

<x-mail::subcopy>
{{ config('site.company_name') }}@if (config('site.address')) · {{ config('site.address') }}@endif @if (config('site.kvk')) · KvK {{ config('site.kvk') }}@endif @if (config('site.vat_number')) · btw {{ config('site.vat_number') }}@endif
@if (config('site.email'))
<br>Vragen? Mail naar {{ config('site.email') }}.
@endif
</x-mail::subcopy>
</x-mail::message>
