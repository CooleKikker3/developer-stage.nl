{{-- Foutpagina's in de stijl van de kaart. Bewust zonder externe bestanden: ze moeten ook werken als de rest stuk is. --}}
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | developer-stage.nl</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        * { box-sizing: border-box; }
        body {
            display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 24px;
            background: #111111; color: #f4f4f5;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }
        main { max-width: 460px; text-align: center; }
        svg { width: 56px; height: 56px; }
        .code { margin: 24px 0 0; color: #c8f169; font-size: 14px; font-weight: 700; letter-spacing: 0.08em; }
        h1 { margin: 8px 0 0; font-size: 28px; line-height: 1.2; }
        p { margin: 12px 0 0; color: #c9c9cf; font-size: 16px; line-height: 1.6; }
        a.button {
            display: inline-block; margin-top: 28px; padding: 12px 20px; border-radius: 10px;
            background: #c8f169; color: #141414; font-weight: 600; text-decoration: none;
        }
        a.button:hover { filter: brightness(1.05); }
    </style>
</head>
<body>
    <main>
        <svg viewBox="0 0 64 64" aria-hidden="true">
            <rect width="64" height="64" rx="14" fill="#1a1a1c"/>
            <g fill="none" stroke="#c8f169" stroke-width="6" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="22,20 10,32 22,44"/>
                <polyline points="42,20 54,32 42,44"/>
                <line x1="36" y1="16" x2="28" y2="48"/>
            </g>
        </svg>
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a class="button" href="{{ rtrim(config('app.web_url'), '/') }}/">Terug naar de kaart</a>
    </main>
</body>
</html>
