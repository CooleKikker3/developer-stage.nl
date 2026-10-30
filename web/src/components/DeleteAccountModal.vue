<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { ApiError } from '@/api';
import { deleteAccount } from '@/auth';
import { showNotice } from '@/pass';

// Account verwijderen (AVG). Alles gaat mee: opgeslagen stages, reviews, alerts, checks en de Stagepas.
const emit = defineEmits(['close']);

const password = ref('');
const error = ref('');
const busy = ref(false);

async function submit() {
  busy.value = true;
  error.value = '';
  try {
    await deleteAccount(password.value);
    showNotice('Je account is verwijderd.');
    emit('close');
  } catch (exception) {
    error.value = exception instanceof ApiError && exception.errors.password
      ? exception.errors.password[0]
      : exception.message || 'Verwijderen lukt nu niet.';
  } finally {
    busy.value = false;
  }
}

function onKeydown(event) {
  if (event.key === 'Escape' && !busy.value) emit('close');
}
onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
  <Teleport to="body">
    <div class="backdrop" @click.self="!busy && emit('close')">
      <form class="modal" role="dialog" aria-modal="true" aria-labelledby="delete-title" @submit.prevent="submit">
        <h2 id="delete-title">Account verwijderen</h2>
        <p>
          Dit verwijdert je account met alles erin: opgeslagen stages, reviews, stage-alerts, je brief- en CV-checks
          en je Stagepas. Dit kan niet ongedaan worden gemaakt.
        </p>
        <label>
          Je wachtwoord
          <input v-model="password" type="password" autocomplete="current-password" required />
        </label>
        <p v-if="error" class="error">{{ error }}</p>
        <div class="actions">
          <button type="button" class="secondary" :disabled="busy" @click="emit('close')">Annuleren</button>
          <button type="submit" class="danger" :disabled="busy || !password">
            {{ busy ? 'Verwijderen…' : 'Account definitief verwijderen' }}
          </button>
        </div>
      </form>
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
  display: flex;
  flex-direction: column;
  gap: 14px;
  width: min(440px, 100%);
  padding: 24px;
  border-radius: 16px;
  background: var(--panel);
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
  color: var(--text);
}

h2 {
  margin: 0;
  font-size: 21px;
}

p {
  margin: 0;
  color: var(--text-soft);
  font-size: 14px;
  line-height: 1.5;
}

label {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
}

input {
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: 8px;
  font: inherit;
  font-weight: normal;
}

.error {
  color: var(--danger);
  font-size: 13px;
}

.actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.secondary,
.danger {
  padding: 10px 14px;
  border-radius: 8px;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.secondary {
  border: 1px solid var(--border);
  background: none;
  color: var(--text);
}

.danger {
  border: none;
  background: var(--danger);
  color: #1a0a0a;
}

.danger:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
</style>
