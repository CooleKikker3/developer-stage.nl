# developer-stage.nl

Alle stagebedrijven voor studenten Software Development op één kaart.

```
developer-stage.nl/
├── api/   Laravel 13 – database, REST-API en beheerpaneel (/admin)
└── web/   Vue 3 + Vite – de kaart die studenten gebruiken
```

Live zetten? Zie [DEPLOYMENT.md](DEPLOYMENT.md).

## Opstarten (lokaal)

Je hebt PHP 8.3+, Composer en Node 20.19+ nodig. Start de API en de webapp elk in een eigen terminal.

### 1. API

```sh
cd api
composer install
cp .env.example .env        # alleen de eerste keer
php artisan key:generate    # alleen de eerste keer
php artisan migrate:fresh --seed
php artisan serve
```

De API draait nu op http://127.0.0.1:8000.

### 2. Webapp

```sh
cd web
npm install
npm run dev
```

Open http://localhost:5173. Vite stuurt alle verzoeken naar `/api/...` door naar Laravel (zie `web/vite.config.js`).

### Testaccounts (na `--seed`)

| Rol        | E-mail              | Wachtwoord |
|------------|---------------------|------------|
| Beheerder  | pctcoen@gmail.com   | password   |
| Student    | student@example.com | password   |
| Bedrijf (Waalweb) | bedrijf@example.com | password |
| Bedrijf met openstaande claim (Grachtcode) | lisa@grachtcode.example | password |

### Externe diensten (`api/.env`)

| Sleutel | Waarvoor | Zonder sleutel |
|---|---|---|
| `MAPTILER_KEY` | Adres → coördinaten (vertrekpunt, vestigingen) | Adres zoeken werkt niet |
| `OPENROUTESERVICE_KEY` | Reistijd fiets en auto (gratis via openrouteservice.org) | Schatting op basis van afstand |
| `GOOGLE_ROUTES_KEY` | Reistijd openbaar vervoer (Google Routes API, betaald) | Schatting op basis van afstand |
| `MOLLIE_KEY` | Stagepas betalen (mollie.com; `test_...` = proefbetalingen) | Lokaal: pas meteen gratis (demo) |
| `ANTHROPIC_API_KEY` | Brief- en CV-check (console.anthropic.com) | Lokaal: voorbeeldantwoord |

### Stagepas

Studenten kunnen eenmalig een Stagepas kopen (prijs: `STAGEPAS_PRICE`, standaard € 10) via Mollie.
Zoeken, filteren en solliciteren blijft gratis; met de pas krijg je er dit bij:

- **Brief- en CV-check**: feedback van Claude op je motivatiebrief en/of CV (PDF) voor één vacature.
  Standaard 20 per pas (`LETTER_CHECKS_PER_PASS`) en 1 per dag (`LETTER_CHECKS_PER_DAY`). Op? Dan koop je er
  10 bij voor € 5 (`CHECK_BUNDLE_SIZE`, `CHECK_BUNDLE_PRICE`). Je eerdere feedback staat in het accountmenu onder
  "Mijn brief- en CV-checks". Alleen de feedback wordt bewaard, niet de brief of het CV.
- **Alle reviews lezen**: zonder pas zie je de sterren en titel, de tekst is vergrendeld.
- **Reistijd-kaart**: gekleurde gebieden rond je vertrekpunt (15, 30, 45 min). Fiets en auto via
  openrouteservice (isochronen), OV en zonder sleutel als cirkels op basis van de schatting.
- **Stage-alerts**: filters van de kaart opslaan (max. 5); `php artisan alerts:send` mailt elke ochtend
  om 08:00 de nieuwe vacatures die passen. Afmelden kan met één klik in de mail.

Beheerders hebben de pas altijd. In het beheer zie je per gebruiker of hij de pas heeft. Het dashboard
zet de opbrengst (echte Mollie-betalingen) naast de AI-kosten, rechtstreeks van Anthropic
(`ANTHROPIC_ADMIN_KEY`). Kosten van vandaag komen er morgen bij.

### Nachtelijke linkcheck

`php artisan vacancies:check-links` controleert of de links van actieve vacatures nog werken. Hij draait
elke nacht om 03:00 via de scheduler: lokaal met `php artisan schedule:work`, op een server met een
cronjob die elke minuut `php artisan schedule:run` uitvoert. Kapotte of doorgestuurde links komen
vooraan in "Vacatures controleren". Het keurmerk zelf blijft handwerk.

### Bedrijfsportaal

Op http://127.0.0.1:8000/bedrijf maken bedrijven een account (met e-mailbevestiging) en claimen ze hun bedrijf.
Hoort het bevestigde e-mailadres bij de website van het bedrijf (lisa@pixel.nl bij pixel.nl), dan is de claim
meteen goedgekeurd. Anders (Gmail, ander domein, bedrijf zonder website) keurt een beheerder hem goed.
Een beheerder keurt de claim goed onder **Bedrijfsclaims**. Daarna beheert het bedrijf zelf zijn profiel,
vestigingen en vacatures, en reageert het op reviews (die anoniem blijven). Verandert een bedrijf de link
van een vacature, dan vervalt het keurmerk tot het team opnieuw controleert.

- **Overzicht**: kerncijfers (vacatures, keurmerk, beoordeling, hoe vaak studenten vacatures bewaarden),
  een checklist "profiel compleet" en reviews die nog een reactie nodig hebben.
- **Team**: collega's uitnodigen per e-mail (link 7 dagen geldig, alleen bruikbaar met het uitgenodigde
  e-mailadres) en teamleden beheren. Jezelf uit het team halen kan niet, zodat niemand het bedrijf buitensluit.

### E-mail en wachtwoord vergeten

Lokaal staat `MAIL_MAILER=log`: e-mails (uitnodigingen, wachtwoord vergeten) komen in
`api/storage/logs/laravel.log`. Zet op een server een echte mailserver in `api/.env` (bijv. SMTP).

"Wachtwoord vergeten?" werkt op drie plekken: het inlogvenster van de webapp (de link in de mail opent
de webapp), het bedrijfsportaal en het beheerpaneel.

### Beheerpaneel

Op http://127.0.0.1:8000/admin beheer je bedrijven, technieken en gebruikers (alleen voor beheerders).
Ingelogde beheerders zien in de webapp ook een link "Beheer" in het accountmenu.

- Het **dashboard** toont bovenaan wat er moet gebeuren (meldingen, te controleren vacatures, kapotte links,
  claims, ingestuurde vacatures, adressen die niet kloppen), met een knop erheen. Daaronder de cijfers.
- Het menu is ingedeeld in **Te doen**, **Inhoud** en **Instellingen**. De zoekbalk bovenin vindt bedrijven,
  vacatures en gebruikers.
- **Vacatures** (onder Inhoud) is één lijst met alle vacatures van alle bedrijven, met filters op keurmerk,
  linkcheck, soort en bedrijf. Per vacature: bewerken, "bestaat nog" (goud keurmerk), "bestaat niet meer".
- Een bedrijf heeft **vestigingen** (straat, huisnummer en postcode; de plek op de kaart zoeken we zelf op)
  en **vacatures**. De bedrijfspagina heeft tabbladen: Profiel, Vacatures en Contactpersonen.
- Een vacature is een **meewerkstage** of **afstudeerstage**, met eigen technieken, niveau, start, werkvorm en vergoeding.
- **Technieken** en **Opleidingsniveaus** (MBO 2 t/m WO Master) zijn beheerbare lijsten in het menu.
  Bij opleidingsniveaus bepaal je met slepen de volgorde in de filters.
- Alleen **actieve** vacatures staan op de kaart. Een bedrijf zonder actieve vacatures zie je standaard niet;
  studenten kunnen het wel tonen met het filter **Bedrijven → Alle bedrijven** (grijze stip, URL `?bedrijven=alle`).
- **Vacatures controleren** (bovenaan het menu): één voor één alle actieve vacatures, de langst niet
  gecontroleerde eerst. "Bestaat nog" geeft de vacature het keurmerk *Handmatig gecontroleerd*:
  **goud** tot 14 dagen na de controle, daarna **zilver** tot 30 dagen, daarna geen keurmerk
  (`Vacancy::GOLD_DAYS` / `SILVER_DAYS`). "Bestaat niet meer" zet hem op inactief.
  Het getal in het menu is het aantal actieve vacatures zonder gouden keurmerk.
- Onder **Reviews** lees je de stage-ervaringen van studenten en verwijder je ongepaste reviews.
  Reviews zijn anoniem: de naam van de schrijver zie je alleen hier, nooit in de webapp of API.
- Onder **Meldingen** handel je meldingen van gebruikers af (afgehandeld / negeren / vacature op inactief).
  Vacatures die gemeld zijn als "bestaat niet meer" komen vooraan in "Vacatures controleren".
- Onder **Bedrijfsclaims** keur je aanvragen van bedrijfsaccounts goed of af.
- Onder **Ingestuurde vacatures** staan vacatures die gebruikers via "Vacature plaatsen → Ik heb een stage gevonden"
  hebben doorgegeven (met link of upload). Goedkeuren zet ze direct op de kaart, met een gouden keurmerk.
- Onder **Gebruikers** maak je andere accounts beheerder, of koppel je een account aan een bedrijf.

Zit je zonder beheerder (bijv. op een nieuwe server), maak er dan een via de terminal:

```sh
php artisan tinker
>>> App\Models\User::where('email', 'jij@example.com')->update(['is_admin' => true]);
```

## API

| Methode | Pad                          | Login nodig | Wat                                          |
|---------|------------------------------|-------------|----------------------------------------------|
| GET     | `/api/companies`             | nee         | Alle bedrijven met hun actieve vacatures, incl. vestigingen en contacten |
| POST    | `/api/register`              | nee         | Account maken, geeft een token terug         |
| POST    | `/api/login`                 | nee         | Inloggen, geeft een token terug              |
| POST    | `/api/logout`                | ja          | Token intrekken                              |
| GET     | `/api/user`                  | ja          | Ingelogde gebruiker                          |
| GET     | `/api/applications`          | ja          | "Mijn stages" van de student                 |
| PUT     | `/api/applications/{vacature-id}` | ja     | Vacature bewaren / status of notities wijzigen |
| DELETE  | `/api/applications/{vacature-id}` | ja     | Vacature verwijderen uit "Mijn stages"       |
| GET     | `/api/companies/{slug}/reviews`   | nee*   | Reviews van een bedrijf lezen                |
| PUT     | `/api/companies/{slug}/review`    | ja     | Eigen review schrijven of bewerken (1 per bedrijf) |
| DELETE  | `/api/companies/{slug}/review`    | ja     | Eigen review verwijderen                     |
| POST    | `/api/companies/{slug}/reports`   | ja     | Bedrijf melden (`reason`, optioneel `comment`) |
| POST    | `/api/vacancies/{id}/reports`     | ja     | Vacature melden                              |
| POST    | `/api/vacancy-submissions`        | ja     | Vacature doorgeven (link of upload: PDF/PNG/JPG, max. 5 MB) |
| POST    | `/api/forgot-password`            | nee    | Herstellink per e-mail (altijd hetzelfde antwoord) |
| POST    | `/api/reset-password`             | nee    | Nieuw wachtwoord met de code uit de e-mail   |
| GET     | `/api/geocode?q=3511AA`           | nee    | Adres of postcode → coördinaten              |
| GET     | `/api/travel-times?mode=bicycle&latitude=..&longitude=..` | nee | Reistijd naar alle vestigingen (`transit`, `bicycle`, `car`) |

\* Wie reviews mag lezen, bepaalt de gate `read-reviews` in `api/app/Providers/AppServiceProvider.php`.
Nu is dat iedereen; de paywall komt daar. Het gemiddelde en het aantal reviews staan altijd in `/api/companies`.

Inloggen gaat met een Sanctum-token in de header `Authorization: Bearer <token>`.

Tests draaien: `cd api && php artisan test`

## Deelbare links

De kaart is de enige interface; het pad zegt wat er open staat, de filters staan erachter:

```
/bedrijven/grachtcode                    bedrijf open in de zijbalk
/vacatures/6-frontend-developer          vacature open
/stages/utrecht/laravel                  kaart met zoekterm Utrecht + filter Laravel
/?soort=graduation&tech=vue,laravel&niveau=mbo-4&vergoeding=300
/?gecontroleerd=goud
```

Oude links (`/?bedrijf=grachtcode&vacature=6`) werken nog en worden omgezet.
Live serveert Laravel deze paden met de titel en tekst erin voor zoekmachines (zie [DEPLOYMENT.md](DEPLOYMENT.md));
lokaal serveert Vite ze gewoon als de kaart.
