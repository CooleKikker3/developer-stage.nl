<script setup>
import { ref, reactive, onMounted, onUnmounted } from 'vue';
import { api, ApiError } from '@/api';
import { auth } from '@/auth';
import { loadApplications } from '@/applications';

// "Direct solliciteren": het formulier vraagt precies wat het bedrijf heeft gekozen
const props = defineProps({
  vacancy: { type: Object, required: true },
  companyName: { type: String, required: true },
});
const emit = defineEmits(['close', 'login-required']);

const values = reactive({}); // tekstvelden
const files = reactive({}); // bestanden
const consent = ref(false);
const errors = ref({});
const busy = ref(false);
const sent = ref('');

function onFile(key, event) {
  files[key] = event.target.files[0] ?? null;
}

async function submit() {
  busy.value = true;
  errors.value = {};

  const body = new FormData();
  for (const field of props.vacancy.apply_fields) {
    if (field.type === 'file') {
      if (files[field.key]) body.append(field.key, files[field.key]);
    } else if (values[field.key]) {
      body.append(field.key, values[field.key]);
    }
  }

  try {
    const { message } = await api(`/vacancies/${props.vacancy.id}/apply`, { method: 'POST', body });
    sent.value = message;
    loadApplications(); // in "Mijn stages" staat hij nu op Gesolliciteerd
  } catch (error) {
    if (error instanceof ApiError && Object.keys(error.errors).length) {
      errors.value = error.errors;
    } else {
      // Bijv. 409: al gesolliciteerd
      errors.value = { general: [error.message || 'Versturen lukte niet. Probeer het later opnieuw.'] };
    }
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
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="apply-title">
        <header>
          <div>
            <h2 id="apply-title">Solliciteren</h2>
            <p class="sub">{{ props.vacancy.title }} · {{ props.companyName }}</p>
          </div>
          <button type="button" class="close" aria-label="Sluiten" @click="emit('close')">
            <i class="bi bi-x-lg"></i>
          </button>
        </header>

        <!-- Verstuurd -->
        <template v-if="sent">
          <p class="thanks"><i class="bi bi-send-check-fill"></i> {{ sent }}</p>
          <button class="primary" @click="emit('close')">Sluiten</button>
        </template>

        <!-- Niet ingelogd -->
        <template v-else-if="!auth.user">
          <p class="intro">Log in als student om direct te solliciteren. Je naam en e-mailadres gaan dan automatisch mee.</p>
          <button class="primary" @click="emit('login-required')">Inloggen of account maken</button>
        </template>

        <!-- Bedrijfsaccount -->
        <template v-else-if="auth.user.is_company">
          <p class="intro">Je bent ingelogd met een bedrijfsaccount. Log in als student om te solliciteren.</p>
        </template>

        <!-- Formulier -->
        <form v-else @submit.prevent="submit">
          <p v-if="errors.general" class="error">{{ errors.general[0] }}</p>

          <div class="me">
            <i class="bi bi-person-circle"></i>
            <div>
              <strong>{{ auth.user.name }}</strong>
              <span>{{ auth.user.email }}</span>
            </div>
            <small>gaat altijd mee</small>
          </div>

          <label v-for="field in props.vacancy.apply_fields" :key="field.key">
            <span>
              {{ field.label }}
              <em v-if="field.required">*</em>
              <small v-else class="optional">optioneel</small>
            </span>

            <input v-if="field.type === 'file'" type="file" accept=".pdf,.doc,.docx" :required="field.required" @change="onFile(field.key, $event)" />
            <textarea v-else-if="field.type === 'textarea'" v-model="values[field.key]" rows="5" maxlength="5000" :required="field.required" :placeholder="field.hint ?? ''"></textarea>
            <input v-else v-model="values[field.key]" :type="field.type" maxlength="255" :required="field.required" :placeholder="field.hint ?? ''" />

            <small v-if="field.type === 'file' && field.hint" class="hint">{{ field.hint }}</small>
            <small v-if="errors[field.key]" class="error">{{ errors[field.key][0] }}</small>
          </label>

          <label class="consent">
            <input v-model="consent" type="checkbox" required />
            <span>
              Ik ga akkoord dat mijn gegevens en bestanden per e-mail naar {{ props.companyName }} worden gestuurd.
              developer-stage.nl bewaart je CV en brief niet.
            </span>
          </label>

          <button class="primary" type="submit" :disabled="busy || !consent">
            <i class="bi bi-send"></i> {{ busy ? 'Versturen…' : 'Sollicitatie versturen' }}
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
  gap: 16px;
  width: min(520px, 100%);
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
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

h2 {
  margin: 0;
  font-size: 22px;
}

.sub {
  margin: 4px 0 0;
  color: var(--muted);
  font-size: 14px;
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

.me {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border-radius: 10px;
  background: var(--panel-hover);
}

.me i {
  font-size: 26px;
  color: var(--muted);
}

.me div {
  display: flex;
  flex: 1;
  flex-direction: column;
  font-size: 14px;
}

.me span,
.me small {
  color: var(--muted);
  font-size: 13px;
}

label {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
}

label em {
  color: var(--danger);
  font-style: normal;
}

.optional {
  margin-left: 4px;
  color: var(--muted);
  font-weight: normal;
}

input,
textarea {
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: 8px;
  font: inherit;
  font-weight: normal;
}

input[type='file'] {
  padding: 8px;
}

textarea {
  resize: vertical;
}

.consent {
  flex-direction: row;
  align-items: flex-start;
  gap: 10px;
  color: var(--text-soft);
  font-size: 13px;
  font-weight: normal;
  line-height: 1.5;
}

.consent input {
  margin-top: 3px;
  accent-color: var(--accent);
}

.hint {
  color: var(--muted);
  font-weight: normal;
}

.error {
  margin: 0;
  color: var(--danger);
  font-size: 13px;
  font-weight: normal;
}

.intro {
  margin: 0;
  color: var(--text-soft);
  font-size: 14px;
  line-height: 1.5;
}

.primary {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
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
  opacity: 0.5;
  cursor: not-allowed;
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
