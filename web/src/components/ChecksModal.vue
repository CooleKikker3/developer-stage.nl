<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { api } from '@/api';
import { formatDate } from '@/format';
import { buyChecks, pass } from '@/pass';
import CheckFeedback from '@/components/CheckFeedback.vue';
import ConsentCheckbox from '@/components/ConsentCheckbox.vue';

// Overzicht van al je brief- en CV-checks (vanuit het accountmenu), met hoeveel je er nog hebt
const emit = defineEmits(['close', 'open-vacancy']);

const checks = ref([]);
const remainingTotal = ref(null); // null = geen maximum
const bundle = ref(null); // { size, price }
const loading = ref(true);
const openId = ref(null);

async function load() {
  const data = await api('/letter-checks');
  checks.value = data.data;
  remainingTotal.value = data.remaining_total;
  bundle.value = data.bundle;
}

onMounted(async () => {
  window.addEventListener('keydown', onKeydown);
  try {
    await load();
  } finally {
    loading.value = false;
  }
});
onUnmounted(() => window.removeEventListener('keydown', onKeydown));

function onKeydown(event) {
  if (event.key === 'Escape') emit('close');
}

async function onBuy() {
  if (await buyChecks()) await load();
}

function what(check) {
  return [check.with_letter && 'brief', check.with_cv && 'CV'].filter(Boolean).join(' en ');
}
</script>

<template>
  <Teleport to="body">
    <div class="backdrop" @click.self="emit('close')">
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="checks-title">
        <header>
          <div>
            <h2 id="checks-title"><i class="bi bi-file-earmark-check"></i> Mijn brief- en CV-checks</h2>
            <p v-if="remainingTotal !== null" class="sub">
              Je hebt nog {{ remainingTotal }} {{ remainingTotal === 1 ? 'check' : 'checks' }}.
            </p>
          </div>
          <button type="button" class="close" aria-label="Sluiten" @click="emit('close')">
            <i class="bi bi-x-lg"></i>
          </button>
        </header>

        <!-- Bijkopen: altijd mogelijk, opvallend als ze op zijn -->
        <div v-if="bundle && remainingTotal !== null" class="buy" :class="{ empty: remainingTotal === 0 }">
          <div class="buy-row">
            <span>{{ remainingTotal === 0 ? 'Je checks zijn op.' : 'Meer checks nodig?' }}</span>
            <button class="primary" :disabled="pass.busy || !pass.consent" @click="onBuy">
              {{ pass.busy ? 'Even geduld…' : `${bundle.size} checks voor € ${bundle.price.replace('.', ',')}` }}
            </button>
          </div>
          <ConsentCheckbox />
        </div>
        <p v-if="pass.error" class="error">{{ pass.error }}</p>

        <p v-if="loading" class="hint">Laden…</p>
        <p v-else-if="!checks.length" class="hint">
          Nog geen checks gedaan. Open een vacature op de kaart en klik op
          <em>Check je brief en CV voor deze vacature</em>.
        </p>

        <ul v-else class="list">
          <li v-for="check in checks" :key="check.id" :class="{ open: openId === check.id }">
            <button class="row" :aria-expanded="openId === check.id" @click="openId = openId === check.id ? null : check.id">
              <span class="score">{{ check.feedback.score }}</span>
              <span class="what">
                <strong>{{ check.vacancy?.title ?? 'Vacature niet meer online' }}</strong>
                <small>{{ check.vacancy?.company }}<template v-if="check.vacancy"> · </template>{{ what(check) }} · {{ formatDate(check.created_at) }}</small>
              </span>
              <i class="bi" :class="openId === check.id ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
            </button>
            <div v-if="openId === check.id" class="detail">
              <CheckFeedback :feedback="check.feedback" />
              <button v-if="check.vacancy" class="link" @click="emit('open-vacancy', check.vacancy.id)">
                <i class="bi bi-geo-alt"></i> Open de vacature op de kaart
              </button>
            </div>
          </li>
        </ul>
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
  width: min(600px, 100%);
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
  color: var(--text);
  font-size: 18px;
  cursor: pointer;
}

.buy {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 12px 14px;
  border: 1px solid var(--border);
  border-radius: 12px;
  font-size: 14px;
}

.buy-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.buy.empty {
  border-color: var(--accent);
  background: var(--accent-soft);
}

.primary {
  padding: 10px 14px;
  border: none;
  border-radius: 8px;
  background: var(--accent);
  color: var(--accent-ink);
  font: inherit;
  font-weight: 600;
  white-space: nowrap;
  cursor: pointer;
}

.primary:disabled {
  opacity: 0.6;
  cursor: wait;
}

.hint {
  margin: 0;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.5;
}

.error {
  margin: 0;
  color: var(--danger);
  font-size: 13px;
}

.list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.list li {
  border: 1px solid var(--border);
  border-radius: 12px;
}

.list li.open {
  border-color: var(--muted);
}

.row {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  padding: 12px 14px;
  border: none;
  background: none;
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.row:hover {
  background: var(--panel-hover);
  border-radius: 12px;
}

.row > .score {
  display: grid;
  place-items: center;
  flex-shrink: 0;
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: var(--accent-soft);
  color: var(--accent);
  font-weight: 700;
}

.what {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
  font-size: 14px;
}

.what small {
  color: var(--muted);
  font-size: 12px;
}

.detail {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 0 14px 14px;
}

.link {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 0;
  border: none;
  background: none;
  color: var(--accent);
  font: inherit;
  font-size: 14px;
  cursor: pointer;
}
</style>
