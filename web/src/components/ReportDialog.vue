<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { api, ApiError } from '@/api';
import { REPORT_REASONS } from '@/labels';

const props = defineProps({
  // { type: 'company' | 'vacancy', path: '/companies/slug' of '/vacancies/12', name: 'Grachtcode' }
  target: { type: Object, required: true },
});
const emit = defineEmits(['close']);

const reason = ref('');
const comment = ref('');
const errors = ref({});
const busy = ref(false);
const thanks = ref('');

async function submit() {
  if (!reason.value) {
    errors.value = { reason: ['Kies een reden.'] };
    return;
  }
  busy.value = true;
  errors.value = {};
  try {
    const { message } = await api(`${props.target.path}/reports`, {
      method: 'POST',
      body: { reason: reason.value, comment: comment.value || null },
    });
    thanks.value = message;
  } catch (error) {
    errors.value = error instanceof ApiError && Object.keys(error.errors).length
      ? error.errors
      : { general: [error.status === 429 ? 'Je hebt even te veel gemeld. Probeer het later opnieuw.' : 'Er ging iets mis. Probeer het later opnieuw.'] };
  } finally {
    busy.value = false;
  }
}

function onKeydown(event) {
  if (event.key === 'Escape') emit('close');
}
onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
  <Teleport to="body">
    <div class="backdrop" @click.self="emit('close')">
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="report-title">
        <header>
          <h2 id="report-title">
            {{ props.target.type === 'company' ? 'Bedrijf melden' : 'Vacature melden' }}
          </h2>
          <button type="button" class="close" aria-label="Sluiten" @click="emit('close')">
            <i class="bi bi-x-lg"></i>
          </button>
        </header>

        <!-- Bedankt -->
        <template v-if="thanks">
          <p class="thanks"><i class="bi bi-check-circle-fill"></i> {{ thanks }}</p>
          <button class="primary" @click="emit('close')">Sluiten</button>
        </template>

        <!-- Formulier -->
        <form v-else @submit.prevent="submit">
          <p class="intro">
            Wat is er mis met <strong>{{ props.target.name }}</strong>? Je melding gaat naar ons team,
            niet naar het bedrijf.
          </p>

          <p v-if="errors.general" class="error">{{ errors.general[0] }}</p>

          <fieldset>
            <legend>Reden</legend>
            <label v-for="(label, value) in REPORT_REASONS[props.target.type]" :key="value" class="option">
              <input v-model="reason" type="radio" name="reason" :value="value" />
              {{ label }}
            </label>
            <small v-if="errors.reason" class="error">{{ errors.reason[0] }}</small>
          </fieldset>

          <label class="comment">
            Toelichting {{ reason === 'other' ? '' : '(optioneel)' }}
            <textarea
              v-model="comment"
              rows="3"
              maxlength="1000"
              :required="reason === 'other'"
              placeholder="Wat is er gebeurd of wat klopt er niet?"
            ></textarea>
            <small v-if="errors.comment" class="error">{{ errors.comment[0] }}</small>
          </label>

          <button class="primary" type="submit" :disabled="busy">
            {{ busy ? 'Versturen…' : 'Melding versturen' }}
          </button>
        </form>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.backdrop {
  position: fixed;
  inset: 0;
  z-index: 100;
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
  max-height: calc(100dvh - 32px);
  overflow-y: auto;
  padding: 24px;
  border-radius: 16px;
  background: var(--panel);
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
  color: var(--text);
}

header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

h2 {
  margin: 0;
  font-size: 22px;
}

.close {
  border: none;
  background: none;
  font-size: 18px;
  cursor: pointer;
}

form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.intro {
  margin: 0;
  color: var(--text-soft);
  font-size: 14px;
  line-height: 1.5;
}

fieldset {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin: 0;
  padding: 0;
  border: none;
}

legend {
  margin-bottom: 6px;
  font-size: 14px;
  font-weight: 600;
}

.option {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 10px;
  border-radius: 8px;
  font-size: 14px;
  cursor: pointer;
}

.option:hover {
  background: var(--panel-hover);
}

.option input {
  accent-color: var(--accent);
}

.comment {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
}

textarea {
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: 8px;
  font: inherit;
  font-weight: normal;
  resize: vertical;
}

.error {
  margin: 0;
  color: var(--danger);
  font-size: 13px;
  font-weight: normal;
}

.primary {
  padding: 12px;
  border: none;
  border-radius: 8px;
  background: var(--accent);
  color: var(--accent-ink);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.primary:disabled {
  opacity: 0.6;
}

.thanks {
  display: flex;
  gap: 10px;
  margin: 0;
  font-size: 15px;
  line-height: 1.5;
}

.thanks i {
  color: var(--success);
  font-size: 20px;
}
</style>
