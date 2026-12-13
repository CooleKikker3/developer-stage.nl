<script setup>
import { computed, onMounted, onUnmounted } from 'vue';
import { legal } from '@/legal';
import { consent } from '@/analytics';

// Voorwaarden, privacyverklaring en contact, als venster op de kaart (geen losse pagina's).
// CONCEPTTEKSTEN: laat ze nakijken voordat de site live gaat. Bedrijfsgegevens komen uit api/.env (SITE_...).
const TABS = { terms: 'Voorwaarden', privacy: 'Privacy', contact: 'Contact' };

const site = computed(() => legal.site ?? {});
const name = computed(() => site.value.company_name || 'developer-stage.nl');
const email = computed(() => site.value.email || '');
const euro = value => (value ? `€ ${String(value).replace('.', ',')}` : '');

function close() {
  legal.open = false;
}

function onKeydown(event) {
  if (event.key === 'Escape') close();
}
onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
  <Teleport to="body">
    <div class="backdrop" @click.self="close">
      <div class="modal" role="dialog" aria-modal="true" aria-label="Voorwaarden, privacy en contact">
        <header>
          <nav class="tabs" role="tablist">
            <button
              v-for="(label, key) in TABS"
              :key="key"
              role="tab"
              :aria-selected="legal.tab === key"
              :class="{ active: legal.tab === key }"
              @click="legal.tab = key"
            >
              {{ label }}
            </button>
          </nav>
          <button type="button" class="close" aria-label="Sluiten" @click="close">
            <i class="bi bi-x-lg"></i>
          </button>
        </header>

        <!-- Algemene voorwaarden -->
        <article v-if="legal.tab === 'terms'" class="text">
          <h2>Algemene voorwaarden</h2>
          <p>Deze voorwaarden gelden voor het gebruik van developer-stage.nl, een dienst van {{ name }}.</p>

          <h3>1. De dienst</h3>
          <p>
            Op developer-stage.nl vind je stagevacatures voor studenten Software Development op een kaart. Zoeken, filteren,
            vacatures bekijken en solliciteren is gratis. We controleren vacatures met de hand, maar kunnen niet garanderen
            dat een vacature nog open is of dat je wordt aangenomen.
          </p>

          <h3>2. De Stagepas en extra checks</h3>
          <p>
            De Stagepas kost eenmalig {{ euro(site.pass_price) }} (inclusief btw) en geeft toegang tot extra functies: de brief- en
            CV-check (standaard {{ site.checks_per_pass }} checks, maximaal één per dag), alle reviews, de reistijd-kaart en
            stage-alerts. Extra checks koop je per {{ site.bundle?.size }} voor {{ euro(site.bundle?.price) }}. Er is geen abonnement.
          </p>
          <p>
            De pas en de checks zijn een digitale dienst die direct na betaling ingaat. Bij het kopen geef je toestemming
            voor deze directe levering en verklaar je dat je daarmee afstand doet van je herroepingsrecht.
          </p>

          <h3>3. De brief- en CV-check</h3>
          <p>
            De feedback wordt gemaakt door een AI-model en is bedoeld als hulp. Het is geen garantie dat je sollicitatie
            slaagt; beoordeel de tips altijd zelf.
          </p>

          <h3>4. Reviews en meldingen</h3>
          <p>
            Reviews moeten gaan over je eigen stage-ervaring en mogen niet beledigend of misleidend zijn. We mogen reviews,
            vacatures en accounts verwijderen die deze regels overtreden.
          </p>

          <h3>5. Aansprakelijkheid</h3>
          <p>
            Vacatures komen van bedrijven en openbare bronnen. We zijn niet aansprakelijk voor de inhoud ervan of voor
            afspraken tussen jou en een bedrijf. Onze aansprakelijkheid is in elk geval beperkt tot het bedrag dat je ons
            hebt betaald.
          </p>

          <h3>6. Overig</h3>
          <p>
            We kunnen deze voorwaarden aanpassen; de nieuwste versie staat altijd hier. Op deze voorwaarden is Nederlands
            recht van toepassing.
          </p>
        </article>

        <!-- Privacyverklaring -->
        <article v-else-if="legal.tab === 'privacy'" class="text">
          <h2>Privacyverklaring</h2>
          <p>{{ name }} is verantwoordelijk voor de verwerking van je persoonsgegevens op developer-stage.nl.</p>

          <h3>Welke gegevens en waarom</h3>
          <ul>
            <li><strong>Account:</strong> je naam, e-mailadres en wachtwoord (versleuteld), om in te loggen en je stages en checks te bewaren.</li>
            <li><strong>Reviews:</strong> anoniem zichtbaar; je naam is alleen bekend bij ons, om misbruik te voorkomen.</li>
            <li><strong>Direct solliciteren:</strong> wat je invult en je bestanden sturen we per e-mail naar het bedrijf. Wij bewaren je CV en brief niet.</li>
            <li><strong>Brief- en CV-check:</strong> je brief en CV gaan voor de feedback naar Anthropic (de maker van het AI-model Claude). Wij bewaren alleen de feedback, niet je brief of CV.</li>
            <li><strong>Betalingen:</strong> via Mollie. Wij zien je betaalgegevens niet; we bewaren wat je kocht, het bedrag en de datum.</li>
            <li><strong>Reistijd:</strong> je vertrekpunt blijft in je eigen browser. Voor de berekening sturen we de coördinaten naar MapTiler, openrouteservice of Google; we bewaren ze niet.</li>
            <li><strong>Stage-alerts:</strong> je filters en e-mailadres, om je te mailen over nieuwe stages. Afmelden kan altijd via de link in de mail.</li>
          </ul>

          <h3>Met wie we gegevens delen</h3>
          <p>
            Alleen met de diensten hierboven (Anthropic, Mollie, MapTiler, openrouteservice, Google) en met het bedrijf
            waarbij je solliciteert. We verkopen je gegevens nooit. Sommige van deze diensten werken buiten de EU; zij
            houden zich aan de Europese regels voor gegevensdoorgifte.
          </p>

          <h3>Hoe lang we gegevens bewaren</h3>
          <p>
            Zolang je account bestaat. Verwijder je je account (in het accountmenu), dan verwijderen we je gegevens, je
            reviews en je checks. Betalingen bewaart Mollie voor de wettelijke bewaartermijn van de boekhouding.
          </p>

          <h3>Je rechten</h3>
          <p>
            Je mag je gegevens inzien, laten aanpassen of laten verwijderen. Mail ons<template v-if="email"> op
            <a :href="'mailto:' + email">{{ email }}</a></template>. Ben je het niet eens met hoe we met je gegevens omgaan,
            dan kun je een klacht indienen bij de Autoriteit Persoonsgegevens.
          </p>

          <h3>Cookies</h3>
          <p>
            We gebruiken geen advertentiecookies. Je browser bewaart wat nodig is om ingelogd te blijven en je instellingen
            te onthouden.<template v-if="consent.enabled"> Alleen als je daar toestemming voor geeft, gebruiken we Google Analytics
            om te zien hoe de site gebruikt wordt (anonieme statistieken). Je keuze kun je altijd aanpassen via "Cookies" onderaan de kaart.</template>
          </p>
          <p>
            Zonder cookies tellen we hoe vaak een vacature wordt bekeken en hoe vaak iemand doorklikt om te solliciteren.
            Daarbij slaan we niets over jou op.
          </p>
        </article>

        <!-- Contact -->
        <article v-else class="text">
          <h2>Contact</h2>
          <p>Vragen, een fout gezien of een stage melden? Neem contact met ons op.</p>
          <dl>
            <dt>Naam</dt>
            <dd>{{ name }}</dd>
            <template v-if="email">
              <dt>E-mail</dt>
              <dd><a :href="'mailto:' + email">{{ email }}</a></dd>
            </template>
            <template v-if="site.address">
              <dt>Adres</dt>
              <dd>{{ site.address }}</dd>
            </template>
            <template v-if="site.kvk">
              <dt>KvK</dt>
              <dd>{{ site.kvk }}</dd>
            </template>
            <template v-if="site.vat_number">
              <dt>Btw</dt>
              <dd>{{ site.vat_number }}</dd>
            </template>
          </dl>
        </article>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.backdrop {
  position: fixed;
  inset: 0;
  z-index: 120;
  display: grid;
  place-items: center;
  padding: 16px;
  background: rgba(0, 0, 0, 0.5);
}

.modal {
  display: flex;
  flex-direction: column;
  gap: 8px;
  width: min(640px, 100%);
  max-height: calc(100dvh - 32px);
  overflow-y: auto;
  padding: 20px 24px 24px;
  border-radius: 16px;
  background: var(--panel);
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
  color: var(--text);
}

header {
  position: sticky;
  top: -20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin: -20px -24px 0;
  padding: 16px 24px 12px;
  background: var(--panel);
}

.tabs {
  display: flex;
  gap: 4px;
  padding: 4px;
  border-radius: 10px;
  background: var(--input);
}

.tabs button {
  padding: 8px 14px;
  border: none;
  border-radius: 8px;
  background: none;
  color: var(--muted);
  font: inherit;
  font-size: 14px;
  cursor: pointer;
}

.tabs button.active {
  background: var(--panel-hover);
  color: var(--text);
  font-weight: 600;
}

.close {
  border: none;
  background: none;
  color: var(--text);
  font-size: 18px;
  cursor: pointer;
}

.text {
  color: var(--text-soft);
  font-size: 14px;
  line-height: 1.6;
}

.text h2 {
  margin: 4px 0 8px;
  color: var(--text);
  font-size: 20px;
}

.text h3 {
  margin: 18px 0 4px;
  color: var(--text);
  font-size: 15px;
}

.text p {
  margin: 0 0 8px;
}

.text ul {
  margin: 0;
  padding-left: 18px;
}

.text li + li {
  margin-top: 6px;
}

.text strong {
  color: var(--text);
}

.text a {
  color: var(--accent);
}

dl {
  display: grid;
  grid-template-columns: 80px 1fr;
  gap: 8px 12px;
  margin: 12px 0 0;
}

dt {
  color: var(--muted);
}

dd {
  margin: 0;
  color: var(--text);
}
</style>
