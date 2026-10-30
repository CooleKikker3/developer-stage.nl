<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue';
import { login, register, forgotPassword, resetPassword } from '@/auth';
import { openLegal } from '@/legal';
import { ApiError } from '@/api';

const props = defineProps({
  // Gevuld als de student de link uit de "wachtwoord vergeten"-mail opent
  resetToken: { type: String, default: null },
  resetEmail: { type: String, default: '' },
});
const emit = defineEmits(['close']);

// Bedrijven hebben een eigen portaal in Laravel (Filament)
const COMPANY_PORTAL_URL = import.meta.env.VITE_COMPANY_PORTAL_URL ?? 'http://127.0.0.1:8000/bedrijf';

const audience = ref('student'); // tabblad: 'student' of 'company'
const mode = ref(props.resetToken ? 'reset' : 'login'); // login, register, forgot, reset
const form = reactive({ name: '', email: props.resetEmail, password: '', passwordConfirmation: '' });
const errors = ref({});
const notice = ref(''); // groene melding, bijv. "link verstuurd"
const busy = ref(false);

const titles = {
  login: 'Inloggen',
  register: 'Account maken',
  forgot: 'Wachtwoord vergeten',
  reset: 'Nieuw wachtwoord',
};
const buttons = {
  login: 'Inloggen',
  register: 'Account maken',
  forgot: 'Stuur herstellink',
  reset: 'Wachtwoord opslaan',
};

const needsPassword = computed(() => mode.value !== 'forgot');
const needsConfirmation = computed(() => mode.value === 'register' || mode.value === 'reset');

async function submit() {
  busy.value = true;
  errors.value = {};
  notice.value = '';
  try {
    if (mode.value === 'login') {
      await login(form.email, form.password);
      emit('close');
    } else if (mode.value === 'register') {
      await register(form.name, form.email, form.password, form.passwordConfirmation);
      emit('close');
    } else if (mode.value === 'forgot') {
      notice.value = await forgotPassword(form.email);
    } else {
      notice.value = await resetPassword(props.resetToken, form.email, form.password, form.passwordConfirmation);
      setMode('login', { keepNotice: true });
    }
  } catch (error) {
    // Laravel geeft validatiefouten terug als { errors: { email: ['...'] } }
    errors.value = error instanceof ApiError && Object.keys(error.errors).length
      ? error.errors
      : { general: ['Er ging iets mis. Probeer het later opnieuw.'] };
  } finally {
    busy.value = false;
  }
}

function setMode(newMode, { keepNotice = false } = {}) {
  mode.value = newMode;
  errors.value = {};
  form.password = '';
  form.passwordConfirmation = '';
  if (!keepNotice) notice.value = '';
}

function onKeydown(event) {
  if (event.key === 'Escape') emit('close');
}
onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
  <div class="backdrop" @click.self="emit('close')">
    <form class="modal" role="dialog" aria-modal="true" aria-labelledby="auth-title" @submit.prevent="submit">
      <header>
        <h2 id="auth-title">{{ audience === 'company' ? 'Inloggen' : titles[mode] }}</h2>
        <button type="button" class="close" aria-label="Sluiten" @click="emit('close')">
          <i class="bi bi-x-lg"></i>
        </button>
      </header>

      <!-- Wie ben je? Bij "nieuw wachtwoord" (link uit de mail) is dat al duidelijk -->
      <div v-if="mode !== 'reset'" class="tabs" role="tablist">
        <button
          type="button"
          role="tab"
          :aria-selected="audience === 'student'"
          :class="{ active: audience === 'student' }"
          @click="audience = 'student'"
        >
          <i class="bi bi-mortarboard"></i> Studenten
        </button>
        <button
          type="button"
          role="tab"
          :aria-selected="audience === 'company'"
          :class="{ active: audience === 'company' }"
          @click="audience = 'company'"
        >
          <i class="bi bi-building"></i> Bedrijven
        </button>
      </div>

      <!-- BEDRIJVEN: die loggen in via het bedrijfsportaal -->
      <div v-if="audience === 'company'" class="company-panel">
        <p class="intro">
          Bedrijven loggen in via het <strong>bedrijfsportaal</strong>. Daar beheer je je bedrijfsprofiel,
          vacatures, contactpersonen en team, en reageer je op reviews.
        </p>
        <a class="primary as-link" :href="`${COMPANY_PORTAL_URL}/login`">
          Inloggen als bedrijf <i class="bi bi-arrow-right"></i>
        </a>
        <a class="secondary" :href="`${COMPANY_PORTAL_URL}/register`">
          <i class="bi bi-building-add"></i> Nieuw? Registreer je bedrijf gratis
        </a>
        <p class="switch">
          <a :href="`${COMPANY_PORTAL_URL}/password-reset/request`">Wachtwoord vergeten?</a>
        </p>
      </div>

      <!-- STUDENTEN -->
      <template v-else>
      <p class="intro">
        <template v-if="mode === 'forgot'">Vul je e-mailadres in. We sturen je een link om een nieuw wachtwoord te kiezen.</template>
        <template v-else-if="mode === 'reset'">Kies een nieuw wachtwoord voor {{ form.email }}.</template>
        <template v-else>Log in om bedrijven te bewaren en je sollicitaties bij te houden.</template>
      </p>

      <p v-if="notice" class="notice"><i class="bi bi-check-circle-fill"></i> {{ notice }}</p>
      <p v-if="errors.general" class="error">{{ errors.general[0] }}</p>

      <label v-if="mode === 'register'">
        Naam
        <input v-model="form.name" type="text" autocomplete="name" required />
        <small v-if="errors.name" class="error">{{ errors.name[0] }}</small>
      </label>

      <label v-if="mode !== 'reset'">
        E-mail
        <input v-model="form.email" type="email" autocomplete="email" required autofocus />
      </label>
      <small v-if="errors.email" class="error">{{ errors.email[0] }}</small>

      <label v-if="needsPassword">
        <span class="label-row">
          {{ mode === 'reset' ? 'Nieuw wachtwoord' : 'Wachtwoord' }}
          <button v-if="mode === 'login'" type="button" class="small-link" @click="setMode('forgot')">
            Wachtwoord vergeten?
          </button>
        </span>
        <input
          v-model="form.password"
          type="password"
          :autocomplete="mode === 'login' ? 'current-password' : 'new-password'"
          :minlength="mode === 'login' ? undefined : 8"
          required
        />
        <small v-if="errors.password" class="error">{{ errors.password[0] }}</small>
      </label>

      <label v-if="needsConfirmation">
        Herhaal wachtwoord
        <input v-model="form.passwordConfirmation" type="password" autocomplete="new-password" required />
      </label>

      <p v-if="mode === 'register'" class="terms">
        Door een account te maken ga je akkoord met de
        <button type="button" class="inline-link" @click="openLegal('terms')">voorwaarden</button> en de
        <button type="button" class="inline-link" @click="openLegal('privacy')">privacyverklaring</button>.
        Je krijgt een mail om je e-mailadres te bevestigen.
      </p>

      <button v-if="!(mode === 'forgot' && notice)" class="primary" type="submit" :disabled="busy">
        {{ busy ? 'Even geduld…' : buttons[mode] }}
      </button>

      <p class="switch">
        <template v-if="mode === 'login'">
          Nog geen account?
          <button type="button" @click="setMode('register')">Maak er een aan</button>
        </template>
        <template v-else>
          <button type="button" @click="setMode('login')"><i class="bi bi-arrow-left"></i> Terug naar inloggen</button>
        </template>
      </p>
      </template>
    </form>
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
  gap: 14px;
  width: min(400px, 100%);
  padding: 24px;
  border-radius: 16px;
  background: var(--panel);
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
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

.intro {
  margin: 0;
  color: var(--muted);
  font-size: 14px;
}

label {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 14px;
  font-weight: 600;
}

input {
  padding: 11px 12px;
  border: 1px solid var(--border);
  border-radius: 8px;
  font: inherit;
  font-weight: normal;
}

input:focus {
  outline: 2px solid var(--accent);
  outline-offset: -1px;
  border-color: transparent;
}

.error {
  margin: 0;
  color: var(--danger);
  font-size: 13px;
  font-weight: normal;
}

.primary {
  margin-top: 4px;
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

.switch {
  margin: 0;
  font-size: 14px;
  text-align: center;
  color: var(--muted);
}

.label-row {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
}

.small-link {
  padding: 0;
  border: none;
  background: none;
  color: var(--accent);
  font: inherit;
  font-size: 13px;
  font-weight: normal;
  cursor: pointer;
}

.notice {
  display: flex;
  gap: 8px;
  margin: 0;
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--accent-soft);
  color: var(--accent-light);
  font-size: 14px;
  line-height: 1.5;
}

/* Tabbladen Studenten / Bedrijven */
.tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 4px;
  padding: 4px;
  border-radius: 10px;
  background: var(--panel-hover);
}

.tabs button {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 9px;
  border: none;
  border-radius: 7px;
  background: none;
  color: var(--text-soft);
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}

.tabs button.active {
  background: var(--panel);
  color: var(--accent);
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
}

.company-panel {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.primary.as-link {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  text-decoration: none;
}

.secondary {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px;
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--text);
  font-weight: 600;
  text-decoration: none;
}

.secondary:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.switch a {
  color: var(--accent);
}

.switch button {
  border: none;
  background: none;
  color: var(--accent);
  font: inherit;
  cursor: pointer;
}

.terms {
  margin: 0;
  color: var(--muted);
  font-size: 12px;
  line-height: 1.5;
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
</style>
