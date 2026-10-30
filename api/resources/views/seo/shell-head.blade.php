{{-- Kop van de kaart voor één bedrijf, vacature of zoekopdracht (zie SpaShell) --}}
<title>{{ $meta['title'] }} | developer-stage.nl</title>
<meta name="description" content="{{ $meta['description'] }}">
<meta name="robots" content="{{ $meta['robots'] ?? 'index, follow' }}">
<link rel="canonical" href="{{ $meta['canonical'] }}">

<meta property="og:type" content="website">
<meta property="og:site_name" content="developer-stage.nl">
<meta property="og:locale" content="nl_NL">
<meta property="og:title" content="{{ $meta['title'] }}">
<meta property="og:description" content="{{ $meta['description'] }}">
<meta property="og:url" content="{{ $meta['canonical'] }}">
<meta property="og:image" content="{{ \App\Support\SeoUrls::page('og-image.png') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">

@foreach (array_merge([\App\Support\Seo\StructuredData::website()], $meta['json_ld'] ?? []) as $data)
<script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endforeach
