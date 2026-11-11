<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Adressen omzetten naar coördinaten (zelfde sleutel als de kaart in de webapp)
    'maptiler' => [
        'key' => env('MAPTILER_KEY'),
    ],

    // Reistijden. Zonder sleutels geeft de API een schatting op basis van afstand.
    'openrouteservice' => [
        'key' => env('OPENROUTESERVICE_KEY'), // fiets en auto
    ],

    'google_routes' => [
        'key' => env('GOOGLE_ROUTES_KEY'), // openbaar vervoer
    ],

    // Stagepas betalen. test_... = proefbetalingen, live_... = echt geld.
    // Zonder sleutel (alleen lokaal) krijg je de pas meteen, om de functies te proberen.
    'mollie' => [
        'key' => env('MOLLIE_KEY'),
    ],

    'stagepas' => [
        // false = (nog) niet verkopen: de pasfuncties zijn gratis voor ingelogde gebruikers, behalve de
        // brief- en CV-check (kost AI-geld). Zolang er geen KvK-inschrijving en live Mollie-sleutel is.
        'enabled' => (bool) env('STAGEPAS_ENABLED', true),
        'price' => env('STAGEPAS_PRICE', '10.00'), // in euro, inclusief btw
        // Extra brief- en CV-checks bijkopen als je ze op hebt
        'bundle_size' => (int) env('CHECK_BUNDLE_SIZE', 10),
        'bundle_price' => env('CHECK_BUNDLE_PRICE', '5.00'), // in euro, inclusief btw
    ],

    // Brief- en CV-check. Zonder sleutel (alleen lokaal) krijg je een voorbeeldantwoord.
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
        // Hoe grondig het model nadenkt: low, medium, high. Lager = goedkoper en sneller.
        'effort' => env('ANTHROPIC_EFFORT', 'low'),
        // Hoeveel checks per student per dag (kosten beperken). 0 = geen limiet, alleen om te testen.
        'checks_per_day' => (int) env('LETTER_CHECKS_PER_DAY', 1),
        // Hoeveel checks in totaal per Stagepas. 0 = geen maximum.
        'checks_per_pass' => (int) env('LETTER_CHECKS_PER_PASS', 20),
        // AI-kosten op het dashboard, rechtstreeks van Anthropic: Admin API-sleutel (sk-ant-admin...)
        'admin_key' => env('ANTHROPIC_ADMIN_KEY'),
    ],

];
