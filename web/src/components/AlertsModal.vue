<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { api } from '@/api';
import { timeAgo } from '@/format';

// Stage-alerts (Stagepas): de huidige zoekterm en filters opslaan, en je alerts beheren.
// De mail komt elke ochtend, alleen als er iets nieuws is.
const props = defineProps({
  query: { type: String, default: '' },
  filters: { type: Object, required: true },
  // true = geopend vanuit "Filteren": meteen de huidige filters voorstellen
  suggest: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const MAX = 5;
const alerts = ref([]);
const loading = ref(true);
const name = ref(props.query.trim() || 'Mijn stage-alert');
const busy = ref(false);
const error = ref('');

// Wat er wordt opgeslagen (reistijd telt niet mee: die hangt af van je vertrekpunt)
const hasFilters = computed(() => {
  const f = props.filters;
  return props.query.trim() || f.tags.length || f.types.length || f.levels.length || f.periods.length
    || f.workModes.length || f.companyTypes.length || f.recognizedOnly || f.minAllowance > 0 || f.verification;
});

onMounted(async () => {
  window.addEventListener('keydown', onKeydown);
  try {
    alerts.value = (await api('/alerts')).data;
  } finally {
    loading.value = false;
  }
});
onUnmounted(() => window.removeEventListener('keydown', onKeydown));

function onKeydown(event) {
  if (event.key === 'Escape') emit('close');
}

async function save() {
  busy.value = true;
  error.value = '';
  try {
    const { tags, types, levels, periods, workModes, companyTypes, recognizedOnly, minAllowance, verification } = props.filters;
    const { data } = await api('/alerts', {
      method: 'POST',
      body: { name: name.value, query: props.query.trim() || null, filters: { tags, types, levels, periods, workModes, companyTypes, recognizedOnly, minAllowance, verification } },
    });
    alerts.value.unshift(data);
  } catch (exception) {
    error.value = exception.message || 'Opslaan lukte niet.';
  } finally {
    busy.value = false;
  }
}

async function remove(alert) {
  await api(`/alerts/${alert.id}`, { method: 'DELETE' });
  alerts.value = alerts.value.filter(item => item.id !== alert.id);
}
</script>

<template>
  <Teleport to="body">
    <div class="backdrop" @click.self="emit('close')">
      <div class="modal" role="dialog" aria-modal="true" aria-labelledby="alerts-title">
        <header>
          <div>
            <h2 id="alerts-title"><i class="bi bi-bell"></i> Stage-alerts</h2>
            <p class="sub">Elke ochtend een mail als er een nieuwe stage bij je filters op de kaart komt.</p>
          </div>
          <button type="button" class="close" aria-label="Sluiten" @click="emit('close')">
            <i class="bi bi-x-lg"></i>
          </button>
        </header>

        <!-- Nieuwe alert met de huidige filters -->
        <form v-if="props.suggest || hasFilters" class="new" @submit.prevent="save">
          <strong>Nieuwe alert met je huidige zoekopdracht</strong>
          <p v-if="!hasFilters" class="hint">
            Je hebt nog geen filters of zoekterm. Dan krijg je een mail bij élke nieuwe stage.
            Kies eerst filters onder "Filteren" voor een gerichtere alert.
          </p>
          <div class="row">
            <input v-model="name" type="text" maxlength="60" required aria-label="Naam van de alert" />
            <button class="primary" type="submit" :disabled="busy || alerts.length >= MAX">
              <i class="bi bi-bell"></i> Opslaan
            </button>
          </div>
          <p v-if="alerts.length >= MAX" class="hint">Je hebt al {{ MAX }} alerts. Verwijder er eerst een.</p>
          <p v-if="error" class="error">{{ error }}</p>
        </form>

        <section>
          <h3>Je alerts</h3>
          <p v-if="loading" class="hint">Laden…</p>
          <p v-else-if="!alerts.length" class="hint">
            Nog geen alerts. Kies filters op de kaart en klik onder "Filteren" op
            <em>Mail mij nieuwe stages</em>.
          </p>
          <ul v-else>
            <li v-for="alert in alerts" :key="alert.id">
              <div>
                <strong>{{ alert.name }}</strong>
                <span>{{ alert.summary }}</span>
                <small>{{ alert.last_sent_at ? `Laatst gecontroleerd ${timeAgo(alert.last_sent_at)}` : 'Nog niet verstuurd' }}</small>
              </div>
              <button class="remove" :aria-label="`Alert ${alert.name} verwijderen`" title="Verwijderen" @click="remove(alert)">
                <i class="bi bi-trash"></i>
              </button>
            </li>
          </ul>
        </section>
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
  gap: 18px;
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
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  font-size: 21px;
}

h2 i {
  color: var(--accent);
}

h3 {
  margin: 0 0 8px;
  font-size: 15px;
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

.new {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 14px;
  border-radius: 12px;
  background: var(--accent-soft);
  font-size: 14px;
}

.row {
  display: flex;
  gap: 8px;
}

.row input {
  flex: 1;
  min-width: 0;
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: 8px;
  font: inherit;
}

.primary {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 10px 14px;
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

.hint {
  margin: 0;
  color: var(--muted);
  font-size: 13px;
  line-height: 1.5;
}

.error {
  margin: 0;
  color: var(--danger);
  font-size: 13px;
}

ul {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin: 0;
  padding: 0;
  list-style: none;
}

li {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: 10px;
}

li div {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  font-size: 14px;
}

li span {
  color: var(--text-soft);
  font-size: 13px;
}

li small {
  color: var(--muted);
  font-size: 12px;
}

.remove {
  border: none;
  background: none;
  color: var(--muted);
  font-size: 16px;
  cursor: pointer;
}

.remove:hover {
  color: var(--danger);
}
</style>
