<?php

/*
 * Nederlandse foutmeldingen voor de validatieregels die de API gebruikt.
 * Mist er een? Dan valt Laravel terug op de Engelse tekst; voeg hem dan hier toe.
 */
return [
    'between' => [
        'numeric' => ':Attribute moet tussen :min en :max liggen.',
        'string' => ':Attribute moet tussen :min en :max tekens zijn.',
    ],
    'confirmed' => 'De twee wachtwoorden zijn niet hetzelfde.',
    'email' => ':Attribute is geen geldig e-mailadres.',
    'enum' => 'De gekozen :attribute is ongeldig.',
    'exists' => 'De gekozen :attribute bestaat niet.',
    'integer' => ':Attribute moet een geheel getal zijn.',
    'max' => [
        'numeric' => ':Attribute mag niet hoger zijn dan :max.',
        'string' => ':Attribute mag niet langer zijn dan :max tekens.',
    ],
    'min' => [
        'numeric' => ':Attribute moet minimaal :min zijn.',
        'string' => ':Attribute moet minimaal :min tekens zijn.',
    ],
    'password' => [
        'min' => 'Het wachtwoord moet minimaal :min tekens zijn.',
    ],
    'required' => ':Attribute is verplicht.',
    'required_if' => ':Attribute is verplicht.',
    'string' => ':Attribute moet tekst zijn.',
    'unique' => ':Attribute is al in gebruik.',
    'url' => ':Attribute is geen geldige link.',

    // Nederlandse namen voor de velden in de meldingen hierboven
    'attributes' => [
        'name' => 'naam',
        'email' => 'e-mailadres',
        'password' => 'wachtwoord',
        'rating' => 'beoordeling',
        'title' => 'titel',
        'body' => 'tekst',
        'reason' => 'reden',
        'comment' => 'toelichting',
        'status' => 'status',
        'notes' => 'notities',
    ],
];
