<script setup>
import { ref } from 'vue';
import { auth } from '@/auth';

// Uitnodiging voor bedrijven onderaan de kaart. Wegklikken wordt onthouden in deze browser.
const STORAGE_KEY = 'developer-stage-company-banner-closed';
const COMPANY_PORTAL_URL = import.meta.env.VITE_COMPANY_PORTAL_URL ?? 'http://127.0.0.1:8000/bedrijf';

function wasClosed() {
  try {
    return localStorage.getItem(STORAGE_KEY) === '1';
  } catch {
    return false;
  }
}

const visible = ref(!wasClosed());

function close() {
  visible.value = false;
  try {
    localStorage.setItem(STORAGE_KEY, '1');
  } catch {
    // niet erg: dan zie je hem de volgende keer weer
  }
}
</script>

<template>
  <!-- Ingelogd? Dan ben je al gebruiker van de site: geen reclame voor bedrijven -->
  <aside v-if="visible && !auth.user" class="banner" aria-label="Voor bedrijven">
    <i class="bi bi-building-add icon"></i>
    <div class="text">
      <strong>Ben je een bedrijf?</strong>
      <span>Plaats gratis je stagevacatures en bereik studenten Software Development.</span>
    </div>
    <a class="cta" :href="`${COMPANY_PORTAL_URL}/register`" target="_blank" rel="noopener">
      Registreer je bedrijf
    </a>
    <button class="close" aria-label="Sluiten" title="Niet meer tonen" @click="close">
      <i class="bi bi-x-lg"></i>
    </button>
  </aside>
</template>

<style scoped>
.banner {
  position: absolute;
  bottom: 44px; /* boven het MapTiler-logo, dat zichtbaar moet blijven */
  left: 16px;
  z-index: 5;
  display: flex;
  align-items: center;
  gap: 14px;
  max-width: min(560px, calc(100% - 96px));
  padding: 12px 12px 12px 16px;
  border-radius: 14px;
  background: var(--surface);
  box-shadow: 0 6px 24px rgba(0, 0, 0, 0.3);
  color: var(--text);
}

.icon {
  font-size: 26px;
  color: var(--accent-light);
}

.text {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 13px;
  line-height: 1.4;
}

.text strong {
  font-size: 15px;
}

.text span {
  color: var(--text-soft);
}

.cta {
  flex-shrink: 0;
  padding: 9px 14px;
  border-radius: 8px;
  background: var(--accent);
  color: var(--accent-ink);
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
}

.cta:hover {
  filter: brightness(1.1);
}

.close {
  align-self: flex-start;
  padding: 2px;
  border: none;
  background: none;
  color: var(--muted);
  cursor: pointer;
}

/* Mobiel: kort en over de volle breedte */
@media (max-width: 700px) {
  .banner {
    right: 60px; /* ruimte voor de zoomknoppen van de kaart */
    bottom: 52px;
    max-width: none;
  }

  .text span,
  .icon {
    display: none;
  }
}
</style>
