<script setup>
import { ref, computed } from 'vue';
import { VERIFICATION_LEVELS, TRAVEL_MODES } from '@/labels';
import { travel, fastestTo, formatMinutes } from '@/travel';

const query = defineModel({ type: String, default: '' });
const props = defineProps({
  // [{ company, vacancies (passend), addresses (waar die vacatures zijn) }]
  results: { type: Array, required: true },
  allCompanies: { type: Boolean, default: false },
  activeFilterCount: { type: Number, default: 0 },
  filtersOpen: { type: Boolean, default: false },
});
const emit = defineEmits(['select', 'toggle-filters']);

const focused = ref(false);
const showResults = computed(() => focused.value && query.value.trim() !== '');

// Past er maar één vacature? Dan die meteen openklappen.
function select(result) {
  const onlyVacancy = result.vacancies.length === 1 ? result.vacancies[0].id : null;
  emit('select', result.company.slug, onlyVacancy);
  focused.value = false;
}

function selectFirst() {
  if (props.results.length) select(props.results[0]);
}

// "2 vacatures · Utrecht, Amsterdam"
function verifiedCount(result) {
  return result.vacancies.filter(vacancy => vacancy.is_verified).length;
}

// Hoogste keurmerk van de passende vacatures: 'gold', 'silver' of null
function bestLevel(result) {
  const levels = result.vacancies.map(vacancy => vacancy.verification_level);
  return levels.includes('gold') ? 'gold' : levels.includes('silver') ? 'silver' : null;
}

function summary(result) {
  const count = result.open ? 'geen vacatures'
    : result.vacancies.length === 1 ? '1 vacature' : `${result.vacancies.length} vacatures`;
  const cities = [...new Set(result.addresses.map(address => address.city))].join(', ');
  const parts = [count, cities];

  // Met een vertrekpunt: reistijd naar de dichtstbijzijnde vestiging
  const minutes = travel.origin ? fastestTo(result.addresses) : null;
  if (minutes != null) parts.push(`${TRAVEL_MODES[travel.mode].label.toLowerCase()} ${formatMinutes(minutes)}`);

  return parts.filter(Boolean).join(' · ');
}
</script>

<template>
  <div class="search">
    <div class="field">
      <i class="bi bi-search"></i>
      <input
        v-model="query"
        type="search"
        placeholder="Zoek bedrijf, plaats, techniek…"
        aria-label="Zoek een stage"
        @focus="focused = true"
        @blur="focused = false"
        @keydown.enter="selectFirst"
        @keydown.esc="query = ''"
      />
      <button
        class="filter-button"
        :class="{ active: props.filtersOpen || props.activeFilterCount }"
        :aria-expanded="props.filtersOpen"
        @click="emit('toggle-filters')"
      >
        <i class="bi bi-sliders"></i>
        Filteren
        <span v-if="props.activeFilterCount" class="count" :aria-label="`${props.activeFilterCount} actief`">
          {{ props.activeFilterCount }}
        </span>
      </button>
    </div>

    <!-- mousedown.prevent: anders verliest de input eerst focus en verdwijnt de lijst vóór de klik -->
    <ul v-if="showResults" class="results" @mousedown.prevent>
      <li v-for="result in props.results" :key="result.company.id" @click="select(result)">
        <strong>{{ result.company.name }}</strong>
        <span>{{ summary(result) }}</span>
        <span v-if="bestLevel(result)" class="verified" :class="bestLevel(result)">
          <i class="bi bi-award-fill"></i>
          {{ VERIFICATION_LEVELS[bestLevel(result)] }} ·
          {{ verifiedCount(result) === result.vacancies.length ? 'handmatig gecontroleerd' : `${verifiedCount(result)} handmatig gecontroleerd` }}
        </span>
      </li>
      <li v-if="!props.results.length" class="empty">{{ props.allCompanies ? 'Geen bedrijven gevonden' : 'Geen vacatures gevonden' }}</li>
    </ul>
  </div>
</template>

<style scoped>
.search {
  position: relative;
}

.field {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 6px 0 16px;
  border-radius: 12px;
  background: var(--panel);
  box-shadow: var(--shadow);
}

.field > i {
  color: var(--muted);
}

input {
  flex: 1;
  min-width: 0;
  padding: 14px 0;
  border: none;
  outline: none;
  background: transparent;
  font: inherit;
  font-size: 15px;
}

.filter-button {
  display: flex;
  flex-shrink: 0;
  align-items: center;
  gap: 6px;
  height: 36px;
  padding: 0 12px;
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--panel);
  color: var(--text);
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}

.filter-button i {
  font-size: 15px;
}

.filter-button:hover {
  border-color: var(--accent);
  color: var(--accent);
}

.filter-button.active {
  border-color: var(--accent);
  background: var(--accent);
  color: var(--accent-ink);
}

.count {
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 9px;
  background: var(--panel);
  color: var(--accent);
  font-size: 11px;
  font-weight: 700;
  line-height: 18px;
  text-align: center;
}

.results {
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  right: 0;
  z-index: 2;
  max-height: 50vh;
  margin: 0;
  padding: 6px;
  overflow-y: auto;
  list-style: none;
  border-radius: 12px;
  background: var(--panel);
  box-shadow: var(--shadow);
}

.results li {
  display: flex;
  flex-direction: column;
  padding: 10px 12px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
}

.results li:hover {
  background: var(--panel-hover);
}

.results .verified {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-top: 2px;
  font-weight: 600;
}

.results .verified.gold {
  color: var(--gold);
}

.results .verified.silver {
  color: var(--silver);
}

.results span {
  color: var(--muted);
  font-size: 13px;
}

.results .empty {
  color: var(--muted);
  cursor: default;
}

.results .empty:hover {
  background: none;
}
</style>
