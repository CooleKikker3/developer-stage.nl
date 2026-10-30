<main style="max-width: 720px; margin: 40px auto; padding: 0 20px; font-family: system-ui, sans-serif;">
    <h1>Stages software development</h1>
    <p>Zoek op de kaart per plaats, techniek, opleidingsniveau of soort stage.</p>
    <ul>
        @foreach ($pages as $page)
            <li><a href="{{ $page->url() }}">{{ $page->heading() }}</a></li>
        @endforeach
    </ul>
</main>
