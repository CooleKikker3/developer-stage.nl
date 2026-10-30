<script setup>
import { onMounted, onUnmounted } from 'vue';
import { auth } from '@/auth';
import { pass, buyPass, PRICE } from '@/pass';
import ConsentCheckbox from '@/components/ConsentCheckbox.vue';

const emit = defineEmits(['login-required']);

// De vier functies van de pas; de functie waar de student op klikte staat bovenaan en licht op
const FEATURES = [
  { key: 'letter', icon: 'bi-file-earmark-check', title: 'Brief- en CV-check', text: 'Feedback op je motivatiebrief en CV, speciaal voor de vacature waarop je solliciteert. Eén check per dag.' },
  { key: 'reviews', icon: 'bi-chat-quote', title: 'Alle reviews lezen', text: 'Wat stagiairs écht vonden van hun stage, en hoe het bedrijf reageerde.' },
  { key: 'area', icon: 'bi-bullseye', title: 'Reistijd-kaart', text: 'Zie op de kaart waar je binnen 15, 30 en 45 minuten komt met de fiets, auto of het OV.' },
  { key: 'alerts', icon: 'bi-bell', title: 'Stage-alerts', text: 'Een mail zodra er een nieuwe stage bij jouw filters op de kaart komt.' },
];

function features() {
  return [...FEATURES].sort((a, b) => (b.key === pass.reason) - (a.key === pass.reason));
}

function close() {
  pass.modalOpen = false;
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
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="pass-title">
        <button type="button" class="close" aria-label="Sluiten" @click="close">
          <i class="bi bi-x-lg"></i>
        </button>

        <!-- Gekocht -->
        <template v-if="pass.state === 'success'">
          <div class="badge-big"><i class="bi bi-patch-check-fill"></i></div>
          <h2 id="pass-title">Je hebt de Stagepas!</h2>
          <p class="intro">Bedankt. Alles staat voor je klaar:</p>
          <ul class="features compact">
            <li v-for="feature in FEATURES" :key="feature.key">
              <i class="bi" :class="feature.icon"></i>
              <div><strong>{{ feature.title }}</strong><span>{{ feature.text }}</span></div>
            </li>
          </ul>
          <button class="primary" @click="close">Aan de slag</button>
        </template>

        <!-- Betaling niet gelukt -->
        <template v-else-if="pass.state === 'failed'">
          <h2 id="pass-title">De betaling is niet gelukt</h2>
          <p class="intro">
            Er is niets afgeschreven. Duurt je betaling langer (bijvoorbeeld een bankoverschrijving)?
            Dan zie je de Stagepas vanzelf zodra hij binnen is.
          </p>
          <button class="primary" @click="pass.state = 'offer'">Opnieuw proberen</button>
        </template>

        <!-- Aanbod -->
        <template v-else>
          <p class="eyebrow">Stagepas</p>
          <h2 id="pass-title">Vind sneller een stage die écht bij je past</h2>
          <p class="intro">
            Zoeken, filteren en solliciteren blijft altijd gratis. Met de Stagepas krijg je er dit bij,
            voor je hele stagezoektocht:
          </p>

          <ul class="features">
            <li v-for="feature in features()" :key="feature.key" :class="{ highlight: feature.key === pass.reason }">
              <i class="bi" :class="feature.icon"></i>
              <div><strong>{{ feature.title }}</strong><span>{{ feature.text }}</span></div>
            </li>
          </ul>

          <div class="price">
            <strong>{{ PRICE }}</strong>
            <span>eenmalig · geen abonnement</span>
          </div>

          <ConsentCheckbox v-if="auth.user && !auth.user.is_company && auth.user.email_verified" />
          <p v-if="pass.error" class="error">{{ pass.error }}</p>

          <button v-if="!auth.user" class="primary" @click="close(); emit('login-required')">
            Log in of maak een account om de pas te kopen
          </button>
          <p v-else-if="auth.user.is_company" class="intro">
            De Stagepas is voor studenten. Log in met een studentaccount om hem te kopen.
          </p>
          <p v-else-if="!auth.user.email_verified" class="intro verify">
            <i class="bi bi-envelope-exclamation"></i>
            Bevestig eerst je e-mailadres via de link in je mail. Daarna kun je de Stagepas kopen.
          </p>
          <button v-else class="primary" :disabled="pass.busy || !pass.consent" @click="buyPass">
            <i class="bi bi-lock"></i> {{ pass.busy ? 'Even geduld…' : `Koop de Stagepas voor ${PRICE}` }}
          </button>
          <small class="small">Betalen met iDEAL, creditcard of Bancontact, via Mollie.</small>
        </template>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.backdrop {
  position: fixed;
  inset: 0;
  z-index: 110;
  display: grid;
  place-items: center;
  padding: 16px;
  background: rgba(0, 0, 0, 0.5);
}

.modal {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 14px;
  width: min(500px, 100%);
  max-height: calc(100dvh - 32px);
  overflow-y: auto;
  padding: 28px 24px 24px;
  border-radius: 16px;
  background: var(--panel);
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
  color: var(--text);
}

.close {
  position: absolute;
  top: 16px;
  right: 16px;
  border: none;
  background: none;
  font-size: 18px;
  cursor: pointer;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 0;
  color: var(--accent);
  font-size: 13px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

h2 {
  margin: 0;
  padding-right: 24px;
  font-size: 22px;
  line-height: 1.25;
}

.intro {
  margin: 0;
  color: var(--text-soft);
  font-size: 14px;
  line-height: 1.5;
}

.features {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.features li {
  display: flex;
  gap: 12px;
  padding: 12px;
  border: 1px solid var(--border);
  border-radius: 12px;
}

.features li.highlight {
  border-color: var(--accent);
  background: var(--accent-soft);
}

.features i {
  color: var(--accent);
  font-size: 20px;
}

.features div {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 14px;
}

.features span {
  color: var(--muted);
  font-size: 13px;
  line-height: 1.45;
}

.features.compact li {
  padding: 8px 10px;
}

.price {
  display: flex;
  align-items: baseline;
  gap: 10px;
}

.price strong {
  font-size: 28px;
}

.price span {
  color: var(--muted);
  font-size: 14px;
}

.primary {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 13px;
  border: none;
  border-radius: 10px;
  background: var(--accent);
  color: var(--accent-ink);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.primary:disabled {
  opacity: 0.6;
  cursor: wait;
}

.small {
  color: var(--muted);
  font-size: 12px;
  text-align: center;
}

.error {
  margin: 0;
  color: var(--danger);
  font-size: 13px;
}

.badge-big {
  color: var(--accent);
  font-size: 44px;
  line-height: 1;
}
</style>
