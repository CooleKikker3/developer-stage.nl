<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { api, ApiError } from '@/api';
import { timeAgo } from '@/format';
import { buyChecks, pass } from '@/pass';
import CheckFeedback from '@/components/CheckFeedback.vue';
import ConsentCheckbox from '@/components/ConsentCheckbox.vue';

// Brief- en CV-check (Stagepas): feedback voor precies deze vacature, één keer per dag
const props = defineProps({
  vacancy: { type: Object, required: true },
  companyName: { type: String, required: true },
});
const emit = defineEmits(['close']);

const letter = ref('');
const cv = ref(null);
const busy = ref(false);
const loading = ref(true);
const errors = ref({});
const remaining = ref(1); // vandaag nog; null = geen daglimiet
const remainingTotal = ref(null); // nog in je Stagepas; null = geen maximum
const result = ref(null); // { feedback, created_at }
const bundle = ref(null); // { size, price }: extra checks bijkopen

onMounted(async () => {
  window.addEventListener('keydown', onKeydown);
  try {
    const { data } = await api(`/vacancies/${props.vacancy.id}/letter-check`);
    remaining.value = data.remaining_today;
    remainingTotal.value = data.remaining_total;
    bundle.value = data.bundle;
    if (data.last) result.value = data.last;
  } finally {
    loading.value = false;
  }
});
onUnmounted(() => window.removeEventListener('keydown', onKeydown));

function onKeydown(event) {
  if (event.key === 'Escape' && !busy.value) emit('close');
}

async function submit() {
  busy.value = true;
  errors.value = {};
  const body = new FormData();
  if (letter.value.trim()) body.append('letter', letter.value.trim());
  if (cv.value) body.append('cv', cv.value);

  try {
    const { data } = await api(`/vacancies/${props.vacancy.id}/letter-check`, { method: 'POST', body });
    result.value = { feedback: data.feedback, created_at: new Date().toISOString() };
    remaining.value = data.remaining_today;
    remainingTotal.value = data.remaining_total;
  } catch (error) {
    errors.value = error instanceof ApiError && Object.keys(error.errors).length
      ? error.errors
      : { general: [error.message || 'De check lukt nu niet. Probeer het later opnieuw.'] };
  } finally {
    busy.value = false;
  }
}

// Checks op: bundel kopen. Lokaal (demo) is hij meteen binnen, anders via Mollie.
async function onBuy() {
  if (await buyChecks()) remainingTotal.value = (remainingTotal.value ?? 0) + bundle.value.size;
}
</script>

<template>
  <Teleport to="body">
    <div class="backdrop" @click.self="!busy && emit('close')">
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="check-title">
        <header>
          <div>
            <h2 id="check-title"><i class="bi bi-file-earmark-check"></i> Brief- en CV-check</h2>
            <p class="sub">{{ props.vacancy.title }} · {{ props.companyName }}</p>
          </div>
          <button type="button" class="close" aria-label="Sluiten" :disabled="busy" @click="emit('close')">
            <i class="bi bi-x-lg"></i>
          </button>
        </header>

        <p v-if="loading" class="intro">Laden…</p>

        <!-- Feedback -->
        <template v-else-if="result">
          <CheckFeedback :feedback="result.feedback" />
          <p class="meta">
            Feedback van {{ timeAgo(result.created_at) }}.
            <template v-if="remaining === null">Je kunt een nieuwe versie laten checken.</template>
            <template v-else>{{ remaining > 0 ? 'Je kunt vandaag nog een check doen.' : 'Morgen kun je een nieuwe versie laten checken.' }}</template>
          </p>
          <p v-if="remainingTotal !== null" class="meta">Nog {{ remainingTotal }} {{ remainingTotal === 1 ? 'check' : 'checks' }} over.</p>
          <button v-if="remainingTotal !== 0 && (remaining === null || remaining > 0)" class="secondary" @click="result = null">Nieuwe versie checken</button>
        </template>

        <!-- Checks op: bijkopen -->
        <div v-else-if="remainingTotal === 0" class="empty">
          <p class="intro">Je checks zijn op. Koop er {{ bundle.size }} bij om je brieven en CV te blijven checken.</p>
          <ConsentCheckbox />
          <p v-if="pass.error" class="error">{{ pass.error }}</p>
          <button class="primary" :disabled="pass.busy || !pass.consent" @click="onBuy">
            {{ pass.busy ? 'Even geduld…' : `${bundle.size} checks voor € ${bundle.price.replace('.', ',')}` }}
          </button>
        </div>

        <!-- Vandaag al gedaan -->
        <p v-else-if="remaining === 0" class="intro">
          Je hebt vandaag je check al gedaan (voor een andere vacature). Morgen kan het weer.
        </p>

        <!-- Formulier -->
        <form v-else @submit.prevent="submit">
          <p class="intro">
            Plak je motivatiebrief en/of kies je CV. Je krijgt feedback voor <strong>deze</strong> vacature:
            wat goed is, wat beter kan en wat het bedrijf nog mist.<template v-if="remaining !== null"> Je kunt één check per dag doen.</template>
            <template v-if="remainingTotal !== null"> Je hebt er nog {{ remainingTotal }}.</template>
          </p>
          <p v-if="errors.general" class="error">{{ errors.general[0] }}</p>

          <label>
            Motivatiebrief
            <textarea v-model="letter" rows="8" maxlength="8000" placeholder="Beste …,&#10;&#10;Graag solliciteer ik naar…"></textarea>
            <small v-if="errors.letter" class="error">{{ errors.letter[0] }}</small>
          </label>

          <label>
            CV <small class="optional">PDF, max. 5 MB</small>
            <input type="file" accept="application/pdf,.pdf" @change="cv = $event.target.files[0] ?? null" />
            <small v-if="errors.cv" class="error">{{ errors.cv[0] }}</small>
          </label>

          <p class="privacy">
            <i class="bi bi-shield-check"></i>
            We bewaren je brief en CV niet: alleen de feedback, zodat je die later terugziet.
          </p>

          <button class="primary" type="submit" :disabled="busy || (!letter.trim() && !cv)">
            <i class="bi" :class="busy ? 'bi-hourglass-split' : 'bi-stars'"></i>
            {{ busy ? 'Bezig met lezen… (dit duurt even)' : 'Check mijn sollicitatie' }}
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
  width: min(580px, 100%);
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
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  font-size: 21px;
}

h2 i {
  color: var(--accent);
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

.intro {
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

.optional {
  color: var(--muted);
  font-weight: normal;
}

textarea,
input {
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: 8px;
  font: inherit;
  font-weight: normal;
}

textarea {
  resize: vertical;
}

.privacy {
  display: flex;
  gap: 8px;
  margin: 0;
  color: var(--muted);
  font-size: 13px;
}

.privacy i {
  color: var(--success);
}

.error {
  margin: 0;
  color: var(--danger);
  font-size: 13px;
  font-weight: normal;
}

.primary,
.secondary {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 12px;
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

.primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.secondary {
  border: 1px solid var(--border);
  background: var(--panel);
  color: var(--text);
}

.empty {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.meta {
  margin: 0;
  color: var(--muted);
  font-size: 13px;
}
</style>
