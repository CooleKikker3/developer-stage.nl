<script setup>
import { ref } from 'vue';
import { auth, resendVerification } from '@/auth';

// Na registreren: eerst je e-mailadres bevestigen. Tot die tijd kun je wel zoeken en bewaren,
// maar niet betalen, solliciteren, alerts aanzetten of reviews schrijven.
const message = ref('');
const busy = ref(false);

async function resend() {
  busy.value = true;
  try {
    message.value = await resendVerification();
  } catch (error) {
    message.value = error.message || 'Opnieuw sturen lukt nu niet.';
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <div class="verify" role="status">
    <i class="bi bi-envelope-exclamation"></i>
    <span>
      <strong>Bevestig je e-mailadres.</strong>
      {{ message || `We stuurden een link naar ${auth.user.email}.` }}
    </span>
    <button v-if="!message" class="link" :disabled="busy" @click="resend">Opnieuw sturen</button>
  </div>
</template>

<style scoped>
.verify {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border: 1px solid var(--accent);
  border-radius: 12px;
  background: var(--panel);
  box-shadow: var(--shadow);
  color: var(--text-soft);
  font-size: 13px;
  line-height: 1.4;
}

.verify > i {
  color: var(--accent);
  font-size: 18px;
}

.verify strong {
  color: var(--text);
}

.link {
  flex-shrink: 0;
  padding: 0;
  border: none;
  background: none;
  color: var(--accent);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}
</style>
