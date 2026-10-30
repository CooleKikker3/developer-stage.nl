{{-- "Coming Soon" in ontwikkelmodus (DEVELOPMENT_MODE). Op zichzelf staand: geen externe bestanden. --}}
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Binnenkort | developer-stage.nl</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            position: relative; overflow: hidden;
            display: grid; place-items: center; padding: 24px;
            background: #111111; color: #f4f4f5;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }

        /* Stippen als vestigingen op een kaart; een paar lichten op */
        .dots { position: absolute; inset: 0; pointer-events: none; }
        .dots span {
            position: absolute; width: 14px; height: 14px; border-radius: 50%;
            background: #2e2e32; border: 3px solid #1a1a1c;
        }
        .dots span.on { background: #c8f169; animation: pulse 3s ease-in-out infinite; }
        .dots span.on:nth-child(3n) { animation-delay: 1s; }
        .dots span.on:nth-child(3n + 1) { animation-delay: 2s; }
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(200, 241, 105, 0.35); }
            50% { box-shadow: 0 0 0 12px rgba(200, 241, 105, 0); }
        }

        main { position: relative; max-width: 560px; text-align: center; }
        .logo { display: inline-flex; align-items: center; gap: 12px; font-size: 22px; font-weight: 800; letter-spacing: -0.01em; }
        .logo svg { width: 44px; height: 44px; }
        .logo b { color: #c8f169; }
        h1 { margin: 40px 0 0; font-size: clamp(32px, 6vw, 48px); line-height: 1.1; letter-spacing: -0.02em; }
        .lead { margin: 18px 0 0; color: #c9c9cf; font-size: 18px; line-height: 1.6; }
        ul {
            display: grid; gap: 10px; margin: 32px auto 0; padding: 0; max-width: 420px;
            list-style: none; text-align: left;
        }
        li { display: flex; gap: 12px; align-items: flex-start; color: #c9c9cf; font-size: 15px; line-height: 1.5; }
        li svg { flex-shrink: 0; width: 20px; height: 20px; margin-top: 1px; }
        .contact { margin: 36px 0 0; color: #8a8a92; font-size: 14px; }
        .contact a { color: #c8f169; }
    </style>
</head>
<body>
    <div class="dots" aria-hidden="true">
        <span style="left:12%;top:18%"></span><span style="left:20%;top:30%" class="on"></span>
        <span style="left:8%;top:52%"></span><span style="left:16%;top:70%"></span>
        <span style="left:26%;top:84%" class="on"></span><span style="left:6%;top:88%"></span>
        <span style="left:84%;top:14%" class="on"></span><span style="left:90%;top:32%"></span>
        <span style="left:78%;top:46%"></span><span style="left:92%;top:60%" class="on"></span>
        <span style="left:82%;top:76%"></span><span style="left:72%;top:90%" class="on"></span>
        <span style="left:68%;top:8%"></span><span style="left:34%;top:6%"></span>
    </div>

    <main>
        <div class="logo">
            <svg viewBox="0 0 64 64" aria-hidden="true">
                <rect width="64" height="64" rx="14" fill="#1a1a1c"/>
                <g fill="none" stroke="#c8f169" stroke-width="6" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22,20 10,32 22,44"/>
                    <polyline points="42,20 54,32 42,44"/>
                    <line x1="36" y1="16" x2="28" y2="48"/>
                </g>
            </svg>
            <span>developer-stage<b>.nl</b></span>
        </div>

        <h1>Alle stages Software Development op één kaart</h1>
        <p class="lead">
            We zetten de laatste puntjes op de i. Straks vind je hier stagevacatures voor MBO, HBO en WO,
            met de hand gecontroleerd en met je reistijd erbij.
        </p>

        @php($check = '<svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="10" fill="rgba(200,241,105,0.15)"/><polyline points="6,10.5 9,13.5 14.5,7" fill="none" stroke="#c8f169" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>')
        <ul>
            <li>{!! $check !!} Alle stagevacatures op een interactieve kaart</li>
            <li>{!! $check !!} Elke vacature met de hand gecontroleerd: staat hij nog online?</li>
            <li>{!! $check !!} Reistijd met OV, fiets of auto, en direct solliciteren</li>
        </ul>

        @if (config('site.email'))
            <p class="contact">
                Ben je een bedrijf of school en wil je alvast meedoen? Mail naar
                <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a>.
            </p>
        @endif
    </main>
</body>
</html>
