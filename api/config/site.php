<?php

/*
| Gegevens van de onderneming achter developer-stage.nl. Verplicht voor webwinkels (Mollie, consumentenrecht)
| en gebruikt in de aankoopbevestiging en de vensters Voorwaarden, Privacy en Contact op de kaart.
*/
return [
    'company_name' => env('SITE_COMPANY_NAME', 'developer-stage.nl'),
    'kvk' => env('SITE_KVK'),
    'vat_number' => env('SITE_VAT_NUMBER'), // btw-id, bijv. NL001234567B01
    'address' => env('SITE_ADDRESS'), // straat, postcode en plaats op één regel
    'email' => env('SITE_EMAIL', env('MAIL_FROM_ADDRESS')),
    'vat_rate' => 0.21,
];
