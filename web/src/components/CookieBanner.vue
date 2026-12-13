<script setup>
// Toestemming voor Google Analytics. Verschijnt alleen als GA is ingesteld (VITE_GA_ID)
// en de bezoeker nog niet gekozen heeft. Weigeren is net zo makkelijk als accepteren.
import { consent, setConsent } from '@/analytics';
</script>

<template>
  <div v-if="consent.enabled && consent.choice === null" class="cookie-banner" role="dialog" aria-label="Cookies">
    <p>
      Mogen we met Google Analytics anoniem meten hoe de site gebruikt wordt? Zo kunnen we hem beter maken.
    </p>
    <div class="buttons">
      <button class="secondary" @click="setConsent(false)">Weigeren</button>
      <button class="primary" @click="setConsent(true)">Accepteren</button>
    </div>
  </div>
</template>

<style scoped>
.cookie-banner {
  position: fixed;
  left: 50%;
  bottom: 16px;
  z-index: 40;
  display: flex;
  align-items: center;
  gap: 16px;
  width: min(640px, calc(100% - 32px));
  padding: 14px 16px;
  border-radius: 12px;
  background: var(--panel);
  box-shadow: var(--shadow);
  font-size: 14px;
  transform: translateX(-50%);
}

p {
  flex: 1;
  margin: 0;
  color: var(--text-soft);
}

.buttons {
  display: flex;
  gap: 8px;
}

button {
  padding: 8px 14px;
  border-radius: 8px;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.primary {
  border: none;
  background: var(--accent);
  color: var(--accent-ink);
}

.secondary {
  border: 1px solid var(--border);
  background: var(--panel);
  color: var(--text-soft);
}

@media (max-width: 560px) {
  .cookie-banner {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
