@php use App\Support\SeoUrls; @endphp
# developer-stage.nl

> Stagevacatures voor studenten Software Development (MBO en HBO/WO) in Nederland, op een interactieve kaart. Elke vacature wordt door een mens gecontroleerd of hij nog online staat (gouden keurmerk: in de laatste 14 dagen, zilver: in de laatste 30 dagen).

Op dit moment {{ $catalog->vacancies()->count() }} actieve stagevacatures bij {{ $catalog->vacancies()->pluck('company_id')->unique()->count() }} bedrijven. Studenten kunnen filteren op techniek, opleidingsniveau, soort stage (meewerkstage of afstudeerstage), stagevergoeding en reistijd, en bij sommige vacatures direct solliciteren.

## Belangrijkste pagina's

- [Interactieve kaart]({{ SeoUrls::base() }}/): alle vacatures, met filters en reistijd
- [Alle stages per plaats, techniek en niveau]({{ SeoUrls::landing() }})

## Stages per plaats

@foreach ($pages->filter(fn ($page) => $page->citySlug && ! $page->kind) as $page)
- [{{ $page->heading() }}]({{ $page->url() }}): {{ $catalog->filter($page)->count() }} vacatures
@endforeach

## Stages per techniek, niveau en soort

@foreach ($pages->filter(fn ($page) => $page->kind && ! $page->citySlug) as $page)
- [{{ $page->heading() }}]({{ $page->url() }}): {{ $catalog->filter($page)->count() }} vacatures
@endforeach

## Optioneel

- [Sitemap]({{ SeoUrls::page('sitemap.xml') }}): alle vacatures en bedrijven (elke link opent de kaart)
- [Voor bedrijven]({{ SeoUrls::page('bedrijf/register') }}): stagevacatures plaatsen
