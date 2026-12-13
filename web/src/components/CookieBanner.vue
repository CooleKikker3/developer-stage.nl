<script setup>
// Toestemming voor Google Analytics. Verschijnt alleen als GA is ingesteld (VITE_GA_ID)
// en de bezoeker nog niet gekozen heeft. De site is pas te gebruiken na een keuze,
// met twee even grote knoppen (weigeren grijs, accepteren in de huisstijlkleur).
import { consent, setConsent } from '@/analytics';
import { openLegal } from '@/legal';
</script>

<template>
  <div v-if="consent.enabled && consent.choice === null" class="backdrop">
    <div class="cookie-modal" role="dialog" aria-modal="true" aria-labelledby="cookie-title">
      <div class="icon"><i class="bi bi-cookie"></i></div>
      <h2 id="cookie-title">Mogen we meten hoe je de site gebruikt?</h2>
      <p>
        Met Google Analytics zien we anoniem welke pagina's en stages bekeken worden. Daarmee maken we
        developer-stage.nl beter. We gebruiken geen advertentiecookies.
      </p>
      <p class="small">
        Je kunt je keuze altijd aanpassen via "Cookies" onderaan de kaart. Meer in de
        <button type="button" class="inline-link" @click="openLegal('privacy')">privacyverklaring</button>.
      </p>
      <div class="buttons">
        <button type="button" class="refuse" @click="setConsent(false)">Weigeren</button>
        <button type="button" class="accept" @click="setConsent(true)">Accepteren</button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.backdrop {
  position: fixed;
  inset: 0;
  z-index: 90;
  display: grid;
  place-items: center;
  padding: 16px;
  background: rgb(0 0 0 / 0.55);
  backdrop-filter: blur(3px);
}

.cookie-modal {
  width: min(520px, 100%);
  padding: 28px;
  border-radius: 16px;
  background: var(--panel);
  box-shadow: var(--shadow);
  text-align: center;
}

.icon {
  display: inline-grid;
  place-items: center;
  width: 56px;
  height: 56px;
  margin-bottom: 12px;
  border-radius: 999px;
  background: var(--accent-soft);
  color: var(--accent);
  font-size: 26px;
}

h2 {
  margin: 0 0 10px;
  font-size: 20px;
}

p {
  margin: 0 0 12px;
  color: var(--text-soft);
  font-size: 15px;
  line-height: 1.55;
}

.small {
  color: var(--muted);
  font-size: 13px;
}

.inline-link {
  padding: 0;
  border: none;
  background: none;
  color: var(--accent);
  font: inherit;
  text-decoration: underline;
  cursor: pointer;
}

/* Even grote knoppen; weigeren grijs maar goed zichtbaar */
.buttons {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  margin-top: 20px;
}

.buttons button {
  padding: 12px;
  border: none;
  border-radius: 10px;
  font: inherit;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
}

.accept {
  background: var(--accent);
  color: var(--accent-ink);
}

.refuse {
  border: 1px solid var(--border) !important;
  background: var(--border);
  color: var(--text-soft);
}

.buttons button:hover {
  filter: brightness(1.08);
}
</style>
