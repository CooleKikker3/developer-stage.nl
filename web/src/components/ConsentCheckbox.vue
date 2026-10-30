<script setup>
import { pass } from '@/pass';
import { openLegal } from '@/legal';

// Vinkje bij elke aankoop: de Stagepas en checks zijn een digitale dienst die meteen ingaat.
// Zonder deze instemming mag een consument binnen 14 dagen herroepen, ook na gebruik.
</script>

<template>
  <label class="consent">
    <input v-model="pass.consent" type="checkbox" />
    <span>
      Ik wil dat mijn aankoop meteen ingaat en weet dat ik daardoor afstand doe van mijn herroepingsrecht.
      Ik ga akkoord met de <button type="button" class="link" @click="openLegal('terms')">voorwaarden</button>.
    </span>
  </label>
</template>

<style scoped>
.consent {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  color: var(--text-soft);
  font-size: 13px;
  line-height: 1.5;
  text-align: left;
  cursor: pointer;
}

.consent input {
  flex-shrink: 0;
  margin-top: 3px;
}

.link {
  padding: 0;
  border: none;
  background: none;
  color: var(--accent);
  font: inherit;
  text-decoration: underline;
  cursor: pointer;
}
</style>
