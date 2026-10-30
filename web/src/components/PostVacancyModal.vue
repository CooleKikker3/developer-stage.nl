<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue';
import { api, ApiError } from '@/api';
import { auth } from '@/auth';
import { VACANCY_TYPES } from '@/labels';

const props = defineProps({
  // Bekende bedrijven, voor het aanvullen van de bedrijfsnaam
  companies: { type: Array, default: () => [] },
});
const emit = defineEmits(['close', 'login-required']);

const COMPANY_PORTAL_URL = import.meta.env.VITE_COMPANY_PORTAL_URL ?? 'http://127.0.0.1:8000/bedrijf';

const step = ref('choose'); // choose, form, thanks
const form = reactive({ company_name: '', title: '', city: '', type: '', url: '', description: '' });
const file = ref(null);
const errors = ref({});
const busy = ref(false);
const thanks = ref('');

const knownCompany = computed(() =>
  props.companies.find(company => company.name.toLowerCase() === form.company_name.trim().toLowerCase())
);

function onFile(event) {
  file.value = event.target.files[0] ?? null;
}

function startForm() {
  if (!auth.user) {
    emit('login-required');
    return;
  }
  step.value = 'form';
}

async function submit() {
  busy.value = true;
  errors.value = {};

  const body = new FormData();
  for (const [key, value] of Object.entries(form)) {
    if (value) body.append(key, value);
  }
  if (knownCompany.value) body.append('company_id', knownCompany.value.id);
  if (file.value) body.append('file', file.value);

  try {
    const { message } = await api('/vacancy-submissions', { method: 'POST', body });
    thanks.value = message;
    step.value = 'thanks';
  } catch (error) {
    errors.value = error instanceof ApiError && Object.keys(error.errors).length
      ? error.errors
      : { general: ['Er ging iets mis. Probeer het later opnieuw.'] };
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
  <div class="backdrop" @click.self="emit('close')">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="post-title">
      <header>
        <h2 id="post-title">
          {{ step === 'form' ? 'Stage doorgeven' : 'Vacature plaatsen' }}
        </h2>
        <button type="button" class="close" aria-label="Sluiten" @click="emit('close')">
          <i class="bi bi-x-lg"></i>
        </button>
      </header>

      <!-- STAP 1: wie ben je? -->
      <div v-if="step === 'choose'" class="choices">
        <a class="choice company" :href="`${COMPANY_PORTAL_URL}/register`" target="_blank" rel="noopener">
          <i class="bi bi-building"></i>
          <span>
            <strong>Ik ben een bedrijf</strong>
            <small>Maak gratis een bedrijfsaccount en plaats en beheer je stagevacatures zelf.</small>
            <ul>
              <li><i class="bi bi-check2"></i> Vacatures plaatsen en bijwerken</li>
              <li><i class="bi bi-check2"></i> Reageren op ervaringen van stagiairs</li>
              <li><i class="bi bi-check2"></i> Zichtbaar voor studenten Software Development</li>
            </ul>
            <span class="cta">Registreer je bedrijf <i class="bi bi-arrow-right"></i></span>
          </span>
        </a>

        <button type="button" class="choice" @click="startForm">
          <i class="bi bi-lightbulb"></i>
          <span>
            <strong>Ik heb een stage gevonden</strong>
            <small>
              Zag je een stagevacature die hier nog niet staat? Geef hem door: ons team controleert hem
              en zet hem op de kaart.
            </small>
            <span class="cta">
              {{ auth.user ? 'Vacature doorgeven' : 'Log in om door te geven' }} <i class="bi bi-arrow-right"></i>
            </span>
          </span>
        </button>
      </div>

      <!-- STAP 2: stage doorgeven -->
      <form v-else-if="step === 'form'" @submit.prevent="submit">
        <p v-if="errors.general" class="error">{{ errors.general[0] }}</p>

        <label>
          Bedrijf
          <input v-model="form.company_name" type="text" list="known-companies" required maxlength="255" />
          <datalist id="known-companies">
            <option v-for="company in props.companies" :key="company.id" :value="company.name"></option>
          </datalist>
          <small v-if="knownCompany" class="hint"><i class="bi bi-check2"></i> Dit bedrijf staat al op de kaart</small>
          <small v-if="errors.company_name" class="error">{{ errors.company_name[0] }}</small>
        </label>

        <div class="row">
          <label>
            Titel van de vacature
            <input v-model="form.title" type="text" required maxlength="255" placeholder="bijv. Stagiair frontend" />
            <small v-if="errors.title" class="error">{{ errors.title[0] }}</small>
          </label>
          <label>
            Plaats
            <input v-model="form.city" type="text" required maxlength="100" />
            <small v-if="errors.city" class="error">{{ errors.city[0] }}</small>
          </label>
        </div>

        <label>
          Soort stage
          <select v-model="form.type">
            <option value="">Weet ik niet</option>
            <option v-for="(label, value) in VACANCY_TYPES" :key="value" :value="value">{{ label }}</option>
          </select>
        </label>

        <fieldset>
          <legend>Waar staat de vacature? <span>(link of upload)</span></legend>
          <label>
            Link
            <input v-model="form.url" type="url" placeholder="https://…" maxlength="255" />
            <small v-if="errors.url" class="error">{{ errors.url[0] }}</small>
          </label>
          <label>
            Of upload de vacature (PDF of afbeelding, max. 5 MB)
            <input type="file" accept=".pdf,.png,.jpg,.jpeg" @change="onFile" />
            <small v-if="errors.file" class="error">{{ errors.file[0] }}</small>
          </label>
        </fieldset>

        <label>
          Toelichting (optioneel)
          <textarea v-model="form.description" rows="3" maxlength="5000" placeholder="Bijv. waar je hem zag of wat je weet over de stage"></textarea>
        </label>

        <div class="actions">
          <button type="button" class="link" @click="step = 'choose'"><i class="bi bi-arrow-left"></i> Terug</button>
          <button type="submit" class="primary" :disabled="busy">{{ busy ? 'Versturen…' : 'Doorgeven' }}</button>
        </div>
      </form>

      <!-- STAP 3: bedankt -->
      <template v-else>
        <p class="thanks"><i class="bi bi-check-circle-fill"></i> {{ thanks }}</p>
        <button class="primary" @click="emit('close')">Sluiten</button>
      </template>
    </div>
  </div>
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
  width: min(560px, 100%);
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

/* Keuze: bedrijf of student */
.choices {
  display: grid;
  gap: 12px;
}

.choice {
  display: flex;
  gap: 14px;
  padding: 16px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--panel);
  color: inherit;
  font: inherit;
  text-align: left;
  text-decoration: none;
  cursor: pointer;
}

.choice:hover {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px var(--accent-soft);
}

.choice.company {
  border-color: var(--accent);
  background: var(--panel-hover);
}

.choice > i {
  font-size: 26px;
  color: var(--accent);
}

.choice > span {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.choice strong {
  font-size: 16px;
}

.choice small {
  color: var(--text-soft);
  font-size: 14px;
  line-height: 1.5;
}

.choice ul {
  margin: 2px 0 0;
  padding: 0;
  list-style: none;
  font-size: 13px;
  color: var(--text-soft);
}

.choice li i {
  color: var(--success);
}

.cta {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-top: 4px;
  color: var(--accent);
  font-size: 14px;
  font-weight: 600;
}

/* Formulier */
form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

label {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
}

.row {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 12px;
}

input,
select,
textarea {
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--panel);
  font: inherit;
  font-weight: normal;
}

input[type='file'] {
  padding: 8px;
}

textarea {
  resize: vertical;
}

fieldset {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin: 0;
  padding: 14px;
  border: 1px solid var(--border);
  border-radius: 10px;
}

legend {
  padding: 0 4px;
  font-size: 14px;
  font-weight: 600;
}

legend span {
  color: var(--muted);
  font-weight: normal;
}

.hint {
  color: var(--success);
  font-weight: normal;
}

.error {
  margin: 0;
  color: var(--danger);
  font-size: 13px;
  font-weight: normal;
}

.actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.primary {
  padding: 12px 20px;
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

.link {
  display: inline-flex;
  gap: 6px;
  padding: 0;
  border: none;
  background: none;
  color: var(--accent);
  font: inherit;
  cursor: pointer;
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

@media (max-width: 500px) {
  .row {
    grid-template-columns: 1fr;
  }
}
</style>
