# Deployment: developer-stage.nl live zetten

Deze handleiding zet developer-stage.nl op de VPS (`217.154.118.71`) en volgt dezelfde opzet als
`VPS.md`: alles als root, de website draait als `www-data`, eigen PHP-FPM-pool, nginx ervoor en
Cloudflare daarvoor. Loop de stappen van boven naar beneden door.

> **Belangrijk:** draai op de live server **nooit** `php artisan db:seed` of `migrate:fresh --seed`.
> De seeders maken fictieve demobedrijven en testaccounts met het wachtwoord `password`.

| | |
| --- | --- |
| Domein | `developer-stage.nl` (en `www.` → doorsturen) |
| Map | `/var/www/developer-stage` |
| Repository | `https://github.com/CooleKikker3/developer-stage.nl` |
| PHP-FPM-pool | `developer-stage`, socket `/run/php/php8.5-fpm-developer-stage.sock` |
| nginx-bestand en logs | `developer-stage` |
| Database | SQLite: `api/database/database.sqlite` |

De naam `developer-stage` is overal gelijk: map, pool, socket, nginx-bestand, cron en back-up.

---

## Hoe het in elkaar zit

Eén repository met twee delen: `api/` (Laravel, beheer en bedrijfsportaal) en `web/` (de kaart, Vue).
Alles draait op **één domein**; nginx kijkt naar het pad:

```
https://developer-stage.nl
│
├── /assets/..., /favicon.svg, ... → bestanden van de kaart (web/dist)
│
├── /                      → Laravel: de kaart (web/dist/index.html), of "Coming Soon" in ontwikkelmodus
├── /api/...               → Laravel: data voor de kaart
├── /admin/...             → Laravel: beheerpaneel (Filament)
├── /bedrijf/...           → Laravel: bedrijfsportaal (Filament)
├── /livewire-.../..., /css|js|fonts/filament → Laravel: hoort bij Filament
├── /bedrijven/..., /vacatures/..., /stages/... → Laravel: de kaart, met dat bedrijf of die vacature open
└── /sitemap.xml, /robots.txt, /llms.txt, /up → Laravel
```

**De kaart is de enige interface.** Laravel leest `web/dist/index.html` in en zet er per pagina de titel,
beschrijving en gestructureerde gegevens (Google for Jobs) in. Zonder `npm run build` krijgen die paden dus een
kale pagina.

Dit is een Laravel-project (soort C in `VPS.md`) met een kaart die je op de server bouwt met Node.

---

# Stap 1 — DNS in Cloudflare

1. Voeg `developer-stage.nl` toe in Cloudflare en zet bij je domeinregistrar de **nameservers van Cloudflare**.
2. Maak deze records. Zet de proxy **eerst uit** (grijs wolkje), zodat certbot in stap 9 rechtstreeks bij de
   server komt. In stap 9 zet je hem aan.

   | Type | Naam | Waarde | Proxy |
   |---|---|---|---|
   | A | `developer-stage.nl` | `217.154.118.71` | uit, later **aan** |
   | AAAA | `developer-stage.nl` | `2a02:2479:13:7700::1` | uit, later **aan** |
   | A | `www` | `217.154.118.71` | uit, later **aan** |
   | AAAA | `www` | `2a02:2479:13:7700::1` | uit, later **aan** |
   | TXT / CNAME | voor Brevo (zie "E-mail via Brevo" in stap 4) | wat Brevo aangeeft | altijd **uit** |

Controleer met `nslookup developer-stage.nl`.

# Stap 2 — Code op de server

```bash
git clone https://github.com/CooleKikker3/developer-stage.nl /var/www/developer-stage
chmod 755 /var/www/developer-stage
```

Is de repository privé, gebruik dan een deploy key (zie `UpManagerAPI/DEPLOY.md`, stap 5).

# Stap 3 — Laravel installeren (map `api`)

```bash
cd /var/www/developer-stage/api
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate          # de enige artisan-opdracht als root: hij schrijft in .env
```

Vul nu `.env` in: zie stap 4. Daarna:

```bash
cd /var/www/developer-stage/api
touch database/database.sqlite

chown root:www-data .env
chmod 640 .env
chown -R www-data:www-data storage bootstrap/cache database

sudo -u www-data php artisan migrate --force      # tabellen aanmaken, zonder demodata
sudo -u www-data php artisan optimize
```

> Draai `php artisan` vanaf nu **altijd** met `sudo -u www-data`, anders maakt root bestanden aan in
> `storage` of `database` waar de website niet meer in kan schrijven.

# Stap 4 — `.env` invullen

`.env.example` staat al ingesteld voor live. Je hoeft alleen dit in te vullen (`nano .env`):

| Sleutel | Wat | Waar haal je het |
|---|---|---|
| `APP_KEY` | Wordt door `key:generate` gevuld | **Bewaar een kopie veilig** (wachtwoordmanager). Kwijt = iedereen moet opnieuw inloggen |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | SMTP-gegevens | Brevo, zie hieronder |
| `MAIL_FROM_ADDRESS` | Afzender, standaard `noreply@developer-stage.nl` | Moet in Brevo als afzender staan, zie hieronder |
| `MAPTILER_KEY` | Adressen omzetten naar coördinaten | cloud.maptiler.com → API keys |
| `SITE_EMAIL` | Contactadres in Voorwaarden, Privacy en Contact (ook zonder KvK verplicht te vullen) | Je eigen adres, bijv. `info@developer-stage.nl` |
| `DEVELOPMENT_ALLOWED_IPS` | Jouw IP-adres, zodat jij de site ziet terwijl de rest "Coming Soon" krijgt | https://api.ipify.org |

### Stagepas: eerst zonder verkoop

`STAGEPAS_ENABLED=false` (standaard in `.env.example`): er wordt niets verkocht. Reviews, reistijd-kaart en
stage-alerts zijn gratis voor ingelogde gebruikers; de brief- en CV-check staat uit. Zo kan de site live zonder
KvK-inschrijving. `MOLLIE_KEY`, `ANTHROPIC_API_KEY` en `SITE_KVK`, `SITE_VAT_NUMBER`, `SITE_ADDRESS` mogen dan leeg blijven.

Zodra je de Stagepas gaat verkopen:

| Sleutel | Wat | Waar haal je het |
|---|---|---|
| `STAGEPAS_ENABLED` | Op `true` | |
| `MOLLIE_KEY` | Betalingen. Begin met `test_...`, daarna `live_...` | mollie.com → Developers → API-keys |
| `ANTHROPIC_API_KEY` | Brief- en CV-check | console.anthropic.com → API keys |
| `SITE_KVK`, `SITE_VAT_NUMBER`, `SITE_ADDRESS` | Je bedrijfsgegevens (wettelijk verplicht bij verkoop, Mollie vraagt erom) | KVK-uittreksel en btw-nummer van de Belastingdienst |

Daarna `sudo -u www-data php artisan optimize`. Controleer ook de checklist voor Mollie en Anthropic in stap 13.

Optioneel:

| Sleutel | Wat |
|---|---|
| `GOOGLE_ROUTES_KEY` | Echte OV-reistijden (zonder: een schatting) |
| `OPENROUTESERVICE_KEY` | Echte reistijden fiets/auto (zonder: een schatting) |
| `ANTHROPIC_ADMIN_KEY` | AI-kosten op het beheerdashboard (Console → Settings → Admin keys) |

Al goed ingesteld, alleen aanpassen als je weet waarom:

| Sleutel | Live-waarde | Toelichting |
|---|---|---|
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | **Nooit `APP_DEBUG=true` live**: dan ziet iedereen foutdetails |
| `APP_URL`, `WEB_URL` | `https://developer-stage.nl` | Links in e-mails, sitemap en canonieke links |
| `SESSION_SECURE_COOKIE` | `true` | Inlogcookie alleen via https |
| `ADMIN_REQUIRE_2FA` | `true` | Beheerders moeten tweestapsverificatie instellen |
| `DEVELOPMENT_MODE` | `true` | **Pas bij de echte livegang op `false`** (stap 13) |
| `STAGEPAS_PRICE`, `CHECK_BUNDLE_SIZE`, `CHECK_BUNDLE_PRICE` | `10.00`, `10`, `5.00` | Prijzen, inclusief btw |
| `LETTER_CHECKS_PER_DAY`, `LETTER_CHECKS_PER_PASS` | `1`, `20` | Limieten van de check. `0` = geen limiet, alleen om te testen |
| `ANTHROPIC_MODEL`, `ANTHROPIC_EFFORT` | `claude-opus-5-5`, `low` | Houd `low` aan: Cloudflare wacht maximaal 100 seconden |
| `QUEUE_CONNECTION` | `sync` | Mails gaan direct de deur uit, geen wachtrij-verwerker nodig |

Na **elke** wijziging in `.env`: `sudo -u www-data php artisan optimize`.

### E-mail via Brevo

Brevo (brevo.com) verstuurt de mail; gratis tot 300 mails per dag. De server zelf verstuurt niets.

1. **Account maken** op brevo.com. Brevo vraagt een paar bedrijfsgegevens en controleert je account soms
   eerst; mail versturen werkt pas daarna.
2. **Domein bevestigen:** rechtsboven je naam → **Senders, Domains & Dedicated IPs** → **Domains** →
   **Add a domain** → `developer-stage.nl`. Brevo toont nu een paar DNS-records (een `brevo-code`-TXT,
   DKIM en DMARC). Zet ze precies zo in Cloudflare onder **DNS**, met de proxy **uit** (grijs). Brevo kan
   dit ook automatisch doen als je kiest voor *Authenticate with Cloudflare*. Klik daarna op
   **Authenticate**; het kan even duren voordat Brevo de records ziet.
3. **Afzender toevoegen:** **Senders** → **Add a sender** → naam `developer-stage.nl`, adres
   `noreply@developer-stage.nl`. Met een bevestigd domein hoef je dat adres niet apart te bevestigen.
4. **SMTP-sleutel maken:** rechtsboven je naam → **SMTP & API** → tabblad **SMTP** →
   **Generate a new SMTP key**. Noem hem `developer-stage server`. Je ziet de sleutel maar één keer.
5. **In `.env`:**

   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp-relay.brevo.com
   MAIL_PORT=587
   MAIL_USERNAME=           # de "Login" op het tabblad SMTP (eindigt op @smtp-brevo.com)
   MAIL_PASSWORD=           # de SMTP-sleutel uit stap 4
   MAIL_FROM_ADDRESS="noreply@developer-stage.nl"
   ```

   Daarna `sudo -u www-data php artisan optimize`.
6. **Testen:** vraag op de kaart "Wachtwoord vergeten" aan voor je eigen account. Komt er niets aan, kijk dan
   in Brevo onder **Transactional → Logs** en in `storage/logs/laravel.log`.

Houd bij Brevo `MAIL_USERNAME` (de SMTP-login) en je inlog-e-mailadres uit elkaar; met je gewone wachtwoord
werkt SMTP niet.

> **MapTiler-sleutel beveiligen:** de sleutel staat ook in de kaart en is dus zichtbaar. Stel in het
> MapTiler-dashboard in dat hij alleen werkt vanaf `developer-stage.nl`.

# Stap 5 — De kaart bouwen (map `web`)

Node 22 staat al op de server. De bouwtools staan in de devDependencies, dus hier gewoon `npm ci`
(zonder `--omit=dev`):

```bash
cd /var/www/developer-stage/web
npm ci
npm run build                     # maakt web/dist
```

`npm run build` gebruikt `web/.env.production` (relatieve paden en `https://developer-stage.nl`); niets aan
te passen.

# Stap 6 — PHP-FPM-pool

```bash
nano /etc/php/8.5/fpm/pool.d/developer-stage.conf
```

```ini
[developer-stage]
user = www-data
group = www-data

listen = /run/php/php8.5-fpm-developer-stage.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660

pm = ondemand
pm.max_children = 10
pm.process_idle_timeout = 30s
pm.max_requests = 500

php_admin_value[error_log] = /var/log/php-fpm-developer-stage.log
php_admin_flag[log_errors] = on
php_admin_value[expose_php] = off

; Uploads bij "Vacature plaatsen" en "Direct solliciteren" (cv + brief, elk max. 5 MB)
php_admin_value[upload_max_filesize] = 10M
php_admin_value[post_max_size] = 12M
```

```bash
systemctl restart php8.5-fpm
```

# Stap 7 — nginx

Eerst het echte IP van bezoekers achter Cloudflare. Zonder dit ziet Laravel iedereen als hetzelfde IP van
Cloudflare: dan deelt iedereen samen één inloglimiet, en werkt `DEVELOPMENT_ALLOWED_IPS` niet.

```bash
nano /etc/nginx/snippets/cloudflare-realip.conf
```

```nginx
# Alleen deze adressen (van Cloudflare) mogen het echte bezoekers-IP doorgeven.
# Actuele lijst: https://www.cloudflare.com/ips-v4 en https://www.cloudflare.com/ips-v6
set_real_ip_from 173.245.48.0/20;
set_real_ip_from 103.21.244.0/22;
set_real_ip_from 103.22.200.0/22;
set_real_ip_from 103.31.4.0/22;
set_real_ip_from 141.101.64.0/18;
set_real_ip_from 108.162.192.0/18;
set_real_ip_from 190.93.240.0/20;
set_real_ip_from 188.114.96.0/20;
set_real_ip_from 197.234.240.0/22;
set_real_ip_from 198.41.128.0/17;
set_real_ip_from 162.158.0.0/15;
set_real_ip_from 104.16.0.0/13;
set_real_ip_from 104.24.0.0/14;
set_real_ip_from 172.64.0.0/13;
set_real_ip_from 131.0.72.0/22;
set_real_ip_from 2400:cb00::/32;
set_real_ip_from 2606:4700::/32;
set_real_ip_from 2803:f800::/32;
set_real_ip_from 2405:b500::/32;
set_real_ip_from 2405:8100::/32;
set_real_ip_from 2a06:98c0::/29;
set_real_ip_from 2c0f:f248::/32;
real_ip_header CF-Connecting-IP;
```

Controleer de lijst met de twee links; Cloudflare wijzigt hem af en toe. Dan de site zelf:

```bash
nano /etc/nginx/sites-available/developer-stage
```

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name developer-stage.nl www.developer-stage.nl;

    # www naar zonder www, permanent
    if ($host = www.developer-stage.nl) {
        return 301 https://developer-stage.nl$request_uri;
    }

    include snippets/cloudflare-realip.conf;

    # Bestanden van de kaart (js, css, afbeeldingen). Pagina's lopen via Laravel (onderaan).
    root /var/www/developer-stage/web/dist;

    charset utf-8;
    client_max_body_size 12M;

    access_log /var/log/nginx/developer-stage.access.log;
    error_log  /var/log/nginx/developer-stage.error.log;

    # Laravel: API, beheer, bedrijfsportaal, en de kaart met gegevens voor zoekmachines
    location ~ ^/(api|admin|bedrijf|bedrijven|stages|vacatures|keurmerk|storage|up|coming-soon)(/|$) {
        root /var/www/developer-stage/api/public;
        try_files $uri /index.php?$query_string;
    }
    location ~ ^/(livewire[^/]*|css/filament|js/filament|fonts/filament)/ {
        root /var/www/developer-stage/api/public;
        try_files $uri /index.php?$query_string;
    }
    location ~ ^/(sitemap\.xml|robots\.txt|llms\.txt)$ {
        root /var/www/developer-stage/api/public;
        try_files $uri /index.php?$query_string;
    }

    # Het enige PHP-bestand dat mag draaien
    location = /index.php {
        root /var/www/developer-stage/api/public;
        fastcgi_pass unix:/run/php/php8.5-fpm-developer-stage.sock;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_hide_header X-Powered-By;
        # De brief- en CV-check (Claude) kan langer dan de standaard 60 seconden duren
        fastcgi_read_timeout 180s;
        include fastcgi_params;
    }

    # Gebouwde bestanden van de kaart: de namen bevatten een hash, dus lang cachen mag
    location /assets/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    # Alles wat geen bestand is (ook /): naar Laravel. Dat geeft de kaart, "Coming Soon" of een nette 404.
    location / {
        try_files $uri /index.php?$query_string;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }

    gzip on;
    gzip_types text/css application/javascript application/json application/xml text/plain image/svg+xml;
}
```

Let op: `root` wijst naar `web/dist` en de PHP-blokken naar `api/public`, **nooit** naar de projectmap. Anders
staan `.env` en de database op straat.

# Stap 8 — Aanzetten en testen

```bash
ln -s /etc/nginx/sites-available/developer-stage /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
curl -i http://developer-stage.nl/up
```

Je hoort `200` te krijgen. Zie de tabel in `VPS.md`, stap 4, bij `502`, `403` of `404`.

# Stap 9 — HTTPS en Cloudflare aan

```bash
certbot --nginx -d developer-stage.nl -d www.developer-stage.nl
```

Certbot voegt het `listen 443`-blok en de doorverwijzing van http naar https zelf toe. Daarna in Cloudflare:

1. **DNS:** zet bij alle vier de records de proxy **aan** (oranje wolkje).
2. **SSL/TLS → Overview:** modus **Full (strict)**. Nooit *Flexible*: dan krijg je "te veel doorverwijzingen".
3. **SSL/TLS → Edge Certificates:** **Always Use HTTPS** aan.
4. **Caching → Cache Rules:**
   - **Bypass cache** als het pad begint met `/api/`, `/admin`, `/bedrijf`, `/livewire` of `/storage/`
     (persoonlijke inhoud mag nooit in de cache).
   - **Edge TTL 1 maand** voor `/assets/*` (namen met hash; na een update hoef je niets te legen).
5. **Security → WAF → Custom rules:** als URI Path gelijk is aan `/api/mollie/webhook`, dan **Skip** (alle
   WAF-regels, Bot Fight Mode en rate limiting). Anders komt de melding "betaald" van Mollie niet binnen.
6. **Rules → Redirect Rules:** kies de sjabloon **"Redirect from WWW to root"** (301), zodat
   `www.developer-stage.nl` doorstuurt naar `https://developer-stage.nl`.
7. **Speed → Optimization:** **Rocket Loader uit** (breekt de kaart en het beheer).
8. **Scrape Shield:** **Email Address Obfuscation uit**.

Certbot blijft het certificaat zelf vernieuwen, ook met de proxy aan. Controleren: `certbot renew --dry-run`.

**Extra veilig (aanrader):** laat `ufw` poort 80/443 alleen toe vanaf de Cloudflare-adressen uit stap 7.
Let op: dat geldt voor de hele server, dus ook voor de andere projecten. Doe het alleen als die ook achter
Cloudflare staan.

# Stap 10 — Eerste beheerder en een proefronde

```bash
cd /var/www/developer-stage/api
sudo -u www-data php artisan tinker
>>> $u = App\Models\User::create(['name' => 'Coen', 'email' => 'jij@voorbeeld.nl', 'password' => 'een-sterk-wachtwoord']);
>>> $u->forceFill(['is_admin' => true, 'email_verified_at' => now()])->save();
>>> exit
```

Log in op `https://developer-stage.nl/admin` en stel tweestapsverificatie in (bewaar de herstelcodes).
Andere beheerders maak je voortaan aan onder **Gebruikers**.

De site staat nog in ontwikkelmodus: alleen jouw IP ziet hem. Loop nu alles één keer zelf door:

- [ ] De kaart laadt op `/` en toont vacatures (zet ze in het beheer)
- [ ] Account aanmaken op de kaart → bevestigingsmail komt aan
- [ ] "Wachtwoord vergeten" werkt
- [ ] Stagepas kopen met de `test_...`-sleutel → pas actief, aankoopbevestiging ontvangen
- [ ] Brief- en CV-check uitvoeren
- [ ] Bedrijfsaccount registreren op `/bedrijf/register` en een bedrijf claimen
- [ ] Direct solliciteren → mail met bijlagen komt aan bij het bedrijf, staat in "Sollicitaties" in het portaal
- [ ] Vanaf een ander netwerk (bijv. 4G op je telefoon) zie je "Coming Soon"

# Stap 11 — Geplande taken (cron)

Elke nacht om 03:00 controleert `vacancies:check-links` de links van vacatures, en om 08:00 mailt `alerts:send`
de stage-alerts.

```bash
nano /etc/cron.d/developer-stage
```

```
* * * * * www-data cd /var/www/developer-stage/api && php artisan schedule:run >> /dev/null 2>&1
```

Het bestand moet op een **lege regel** eindigen, anders slaat cron het over. Controleren:
`sudo -u www-data php artisan schedule:list`.

# Stap 12 — Monitor en back-up

**Monitor:** voeg aan `/var/www/monitor/projects.json` toe (komma na het blok ervoor), dan
`systemctl restart monitor`:

```json
  {
    "name": "developer-stage",
    "label": "developer-stage.nl",
    "type": "laravel",
    "domain": "developer-stage.nl",
    "url": "https://developer-stage.nl/up",
    "dir": "/var/www/developer-stage",
    "pool": "developer-stage"
  }
```

`/up` werkt ook in ontwikkelmodus. Zet het project ook in de tabel "Wat al draait" in `VPS.md`.

**Back-up:** de database en de uploads van "Vacature plaatsen". CV's en brieven van direct solliciteren staan
**niet** op de server; die zitten alleen in de e-mail aan het bedrijf.

```bash
nano /usr/local/bin/backup-developer-stage
```

```bash
#!/bin/bash
set -e
DOEL=/var/backups/developer-stage
mkdir -p "$DOEL"
sqlite3 /var/www/developer-stage/api/database/database.sqlite ".backup '$DOEL/database-$(date +%F).sqlite'"
tar -czf "$DOEL/uploads-$(date +%F).tar.gz" -C /var/www/developer-stage/api/storage/app private
find "$DOEL" -name 'database-*.sqlite' -mtime +30 -delete
find "$DOEL" -name 'uploads-*.tar.gz' -mtime +30 -delete
```

```bash
chmod +x /usr/local/bin/backup-developer-stage
echo '30 4 * * * root /usr/local/bin/backup-developer-stage' > /etc/cron.d/backup-developer-stage
```

Haal af en toe een kopie naar je eigen computer, samen met een kopie van `.env` (apart en veilig bewaren):
`scp root@217.154.118.71:/var/backups/developer-stage/* .`

# Stap 13 — De echte livegang

- [ ] Proefronde uit stap 10 helemaal gelukt
- [ ] Teksten in Voorwaarden en Privacy (`web/src/legal.js`) laten nakijken
- [ ] In het beheer staan geen demobedrijven (adressen met `.example`)
- [ ] Alleen met `STAGEPAS_ENABLED=true`: `MOLLIE_KEY` op de `live_...`-sleutel; in Mollie staat het websiteprofiel
      op `https://developer-stage.nl` en is het geverifieerd
- [ ] Uitgavenlimiet ingesteld bij Anthropic (alleen met `STAGEPAS_ENABLED=true`) en, als je hem gebruikt, Google Cloud
- [ ] MapTiler-sleutel beperkt tot `developer-stage.nl`
- [ ] SPF, DKIM en DMARC staan goed (anders komen sollicitaties bij bedrijven in de spam)
- [ ] Back-up heeft minstens één keer gedraaid (`ls /var/backups/developer-stage`)

Dan aanzetten:

```bash
cd /var/www/developer-stage/api
nano .env                                   # DEVELOPMENT_MODE=false
sudo -u www-data php artisan optimize
```

Na de livegang, voor Google:

1. **Google Search Console:** voeg `https://developer-stage.nl` toe en dien `https://developer-stage.nl/sitemap.xml`
   in. In ontwikkelmodus verbood `robots.txt` alles, dus doe dit pas nu.
2. **Bing Webmaster Tools:** ook daar de sitemap indienen (Bing voedt ook ChatGPT en Copilot).
3. **Rich Results Test:** test een vacaturepagina op https://search.google.com/test/rich-results. Je hoort
   "Vacature" (JobPosting) te zien, zonder fouten.
4. Open `/robots.txt`, `/sitemap.xml` en `/llms.txt`: alle links beginnen met `https://developer-stage.nl`.

---

# Updates live zetten

Maak één keer een uitrolscript:

```bash
nano /var/www/developer-stage/deploy.sh
```

```bash
#!/bin/bash
set -e
cd /var/www/developer-stage

sudo -u www-data php api/artisan down --retry=15 || true
git pull origin main

cd api
composer install --no-dev --optimize-autoloader
chown -R www-data:www-data storage bootstrap/cache database
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize

cd ../web
npm ci
npm run build

cd ../api
sudo -u www-data php artisan up
systemctl reload php8.5-fpm
```

```bash
chmod +x /var/www/developer-stage/deploy.sh
```

Daarna is elke update: lokaal committen en pushen, op de server `/var/www/developer-stage/deploy.sh`.

> **Migrations:** vanaf de eerste livegang nooit meer een bestaande migration aanpassen. Elke wijziging aan de
> database wordt een **nieuwe** migration.

---

# Problemen oplossen

| Probleem | Oorzaak / oplossing |
|---|---|
| `Permission denied` of `attempt to write a readonly database` | Root heeft een bestand gemaakt: `chown -R www-data:www-data storage bootstrap/cache database` in `api/` |
| Wijziging in `.env` werkt niet | Config staat in de cache: `sudo -u www-data php artisan optimize` |
| Kaart laadt, maar "Vacatures konden niet geladen worden" | `/api` komt niet bij Laravel: controleer de `location`-regels en het socketpad |
| Beheerpaneel zonder opmaak | `/css/filament` of `/js/filament` komt niet bij Laravel |
| Knoppen in het beheer doen niets | `/livewire-...` komt niet bij Laravel; of Rocket Loader staat aan in Cloudflare |
| `/` of `/bedrijven/...` toont een witte pagina | `web/dist/index.html` ontbreekt: `npm run build` in `web/` |
| Links in e-mails of sitemap wijzen naar `localhost` | `APP_URL` of `WEB_URL` klopt niet; aanpassen en `optimize` |
| "419 Page expired" bij inloggen | `APP_URL` klopt niet, of je zit op `http://` terwijl `SESSION_SECURE_COOKIE=true` |
| Overal "429 Te veel verzoeken" | De `include snippets/cloudflare-realip.conf` ontbreekt |
| Iedereen ziet "Coming Soon", ook jij | Je IP staat niet in `DEVELOPMENT_ALLOWED_IPS` (veranderd? kijk op https://api.ipify.org), of de real-ip-regels ontbreken |
| "Te veel doorverwijzingen" | Cloudflare SSL staat op Flexible; zet hem op Full (strict) |
| Betaald, maar geen Stagepas | De Mollie-webhook wordt door Cloudflare geblokkeerd: WAF-regel uit stap 9 |
| Brief- en CV-check geeft "524" | Cloudflare wacht maximaal 100 seconden. Houd `ANTHROPIC_EFFORT=low` |
| Uploaden mislukt bij grote bestanden | `client_max_body_size` (nginx) of de upload-regels in de pool te laag |
| Geen mail | `MAIL_MAILER=smtp` en de SMTP-gegevens; kijk in `storage/logs/laravel.log` |

Handig bij het zoeken:

```bash
tail -f /var/log/nginx/developer-stage.error.log
tail -f /var/www/developer-stage/api/storage/logs/laravel.log
tail -f /var/log/php-fpm-developer-stage.log
```
