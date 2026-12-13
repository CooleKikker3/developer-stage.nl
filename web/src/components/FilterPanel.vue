<script setup>
import { computed } from 'vue';
import { VACANCY_TYPES, START_PERIODS, WORK_MODES, COMPANY_TYPES, TRAVEL_MODES } from '@/labels';
import { travel } from '@/travel';
import { emptyFilters } from '@/urlState';
import { auth } from '@/auth';
import { passEnabled } from '@/pass';

const filters = defineModel({ type: Object, required: true });
const props = defineProps({
  companies: { type: Array, required: true },
  resultCount: { type: Number, required: true },
  companyCount: { type: Number, required: true },
});

const showOptions = [
  { value: false, label: 'Met vacatures' },
  { value: true, label: 'Alle bedrijven' },
];
const emit = defineEmits(['close', 'save-alert']);

const vacancies = computed(() => props.companies.flatMap(company => company.vacancies));

// Alle technieken die bij minstens één vacature voorkomen, met hoe vaak
const tags = computed(() => {
  const counts = {};
  for (const vacancy of vacancies.value) {
    for (const tag of vacancy.tags) {
      counts[tag.slug] ??= { ...tag, count: 0 };
      counts[tag.slug].count++;
    }
  }
  return Object.values(counts).sort((a, b) => a.name.localeCompare(b.name));
});

// Hoogste vergoeding van alle vacatures, afgerond op € 50, als einde van de schuif
const maxAllowance = computed(() => {
  const highest = Math.max(0, ...vacancies.value.map(vacancy => vacancy.allowance ?? 0));
  return Math.max(50, Math.ceil(highest / 50) * 50);
});

const verificationOptions = [
  { value: '', label: 'Alles' },
  { value: 'silver', label: 'Goud of zilver' },
  { value: 'gold', label: 'Alleen goud' },
];

// Een groep chips: [titel, sleutel in filters, opties als { waarde: label }]
// Opleidingsniveaus die bij minstens één vacature voorkomen, in vaste volgorde: { slug: naam }
const levels = computed(() => {
  const found = {};
  for (const vacancy of vacancies.value) {
    for (const level of vacancy.levels) found[level.slug] = level;
  }
  return Object.fromEntries(
    Object.values(found).sort((a, b) => a.sort_order - b.sort_order).map(level => [level.slug, level.name])
  );
});

const groups = computed(() => [
  ['Soort stage', 'types', VACANCY_TYPES],
  ['Opleidingsniveau', 'levels', levels.value],
  ['Start', 'periods', START_PERIODS],
  ['Werkvorm', 'workModes', WORK_MODES],
  ['Soort bedrijf', 'companyTypes', COMPANY_TYPES],
]);

function toggle(key, value) {
  const list = filters.value[key];
  const index = list.indexOf(value);
  if (index === -1) list.push(value);
  else list.splice(index, 1);
}

function reset() {
  filters.value = emptyFilters();
}
</script>

<template>
  <section class="panel" aria-label="Filters">
    <header>
      <h2>Filters</h2>
      <button class="link" @click="reset">Wis alles</button>
    </header>

    <div class="body">
      <fieldset>
        <legend>Bedrijven</legend>
        <div class="chips" role="radiogroup">
          <button
            v-for="option in showOptions"
            :key="option.label"
            role="radio"
            class="chip"
            :class="{ on: filters.allCompanies === option.value }"
            :aria-checked="filters.allCompanies === option.value"
            @click="filters.allCompanies = option.value"
          >
            {{ option.label }}
          </button>
        </div>
        <small class="hint">Bij "Alle bedrijven" zie je ook bedrijven die nu geen vacature hebben (grijze stip).</small>
      </fieldset>

      <fieldset class="verification">
        <legend><i class="bi bi-award-fill"></i> Handmatig gecontroleerd</legend>
        <div class="chips" role="radiogroup">
          <button
            v-for="option in verificationOptions"
            :key="option.value"
            role="radio"
            class="chip"
            :class="[option.value, { on: filters.verification === option.value }]"
            :aria-checked="filters.verification === option.value"
            @click="filters.verification = option.value"
          >
            {{ option.label }}
          </button>
        </div>
        <small>Goud = ons team zag de vacature in de laatste 14 dagen nog online staan, zilver = in de laatste 30 dagen.</small>
      </fieldset>

      <fieldset>
        <legend>
          Maximale reistijd
          <template v-if="travel.origin">({{ TRAVEL_MODES[travel.mode].label.toLowerCase() }})</template>
        </legend>
        <div v-if="travel.origin" class="chips" role="radiogroup">
          <button
            v-for="minutes in [0, 15, 30, 45, 60, 90]"
            :key="minutes"
            role="radio"
            class="chip"
            :class="{ on: filters.maxTravel === minutes }"
            :aria-checked="filters.maxTravel === minutes"
            @click="filters.maxTravel = minutes"
          >
            {{ minutes ? `${minutes} min` : 'Geen maximum' }}
          </button>
        </div>
        <small v-else class="hint">Vul eerst onder de zoekbalk in waar je vandaan komt.</small>
      </fieldset>

      <fieldset v-for="[title, key, options] in groups" :key="key">
        <legend>{{ title }}</legend>
        <div class="chips">
          <button
            v-for="(label, value) in options"
            :key="value"
            class="chip"
            :class="{ on: filters[key].includes(value) }"
            :aria-pressed="filters[key].includes(value)"
            @click="toggle(key, value)"
          >
            {{ label }}
          </button>
        </div>
      </fieldset>

      <fieldset>
        <legend>Erkend leerbedrijf</legend>
        <div class="chips">
          <button
            class="chip"
            :class="{ on: filters.recognizedOnly }"
            :aria-pressed="filters.recognizedOnly"
            @click="filters.recognizedOnly = !filters.recognizedOnly"
          >
            <i class="bi bi-patch-check"></i> Alleen erkende leerbedrijven
          </button>
        </div>
        <small class="hint">Voor mbo: je stage (BPV) moet bij een door SBB erkend leerbedrijf zijn.</small>
      </fieldset>

      <fieldset>
        <legend>Minimale stagevergoeding</legend>
        <div class="allowance">
          <input
            v-model.number="filters.minAllowance"
            type="range"
            min="0"
            :max="maxAllowance"
            step="50"
            aria-label="Minimale stagevergoeding per maand"
          />
          <output>{{ filters.minAllowance ? `€ ${filters.minAllowance}+ p/m` : 'Geen minimum' }}</output>
        </div>
      </fieldset>

      <fieldset>
        <legend>Technieken</legend>
        <div class="chips">
          <button
            v-for="tag in tags"
            :key="tag.slug"
            class="chip"
            :class="{ on: filters.tags.includes(tag.slug) }"
            :aria-pressed="filters.tags.includes(tag.slug)"
            @click="toggle('tags', tag.slug)"
          >
            {{ tag.name }} <small>{{ tag.count }}</small>
          </button>
        </div>
      </fieldset>
    </div>

    <footer>
      <button class="primary" @click="emit('close')">
        <template v-if="filters.allCompanies">
          Toon {{ props.companyCount }} {{ props.companyCount === 1 ? 'bedrijf' : 'bedrijven' }}
        </template>
        <template v-else>
          Toon {{ props.resultCount }} {{ props.resultCount === 1 ? 'vacature' : 'vacatures' }}
        </template>
      </button>
      <button v-if="!auth.user?.is_company" class="alert-button" @click="emit('save-alert')">
        <i class="bi bi-bell"></i> Mail mij nieuwe stages met deze filters
        <small v-if="passEnabled && !auth.user?.has_pass"><i class="bi bi-stars"></i> Stagepas</small>
      </button>
    </footer>
  </section>
</template>

<style scoped>
.panel {
  display: flex;
  flex-direction: column;
  min-height: 0;
  border-radius: 12px;
  background: var(--panel);
  box-shadow: var(--shadow);
  font-size: 14px;
}

header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 16px 6px;
}

h2 {
  margin: 0;
  font-size: 16px;
}

.body {
  overflow-y: auto;
  /* Ruimte voor de scrollbar altijd vrijhouden, anders verspringt alles als hij verschijnt */
  scrollbar-gutter: stable;
  scrollbar-width: thin;
  padding: 0 16px;
}

fieldset {
  margin: 14px 0 0;
  padding: 0;
  border: none;
}

legend {
  margin-bottom: 8px;
  padding: 0;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--muted);
}

.verification legend {
  display: flex;
  align-items: center;
  gap: 6px;
}

.verification legend i {
  color: var(--gold);
}

.verification small,
.hint {
  display: block;
  margin-top: 6px;
  color: var(--muted);
  font-size: 12px;
}

.chip.silver.on {
  border-color: var(--silver);
  background: var(--silver);
}

.chip.gold.on {
  border-color: var(--gold);
  background: var(--gold);
}

.allowance {
  display: flex;
  align-items: center;
  gap: 12px;
}

.allowance input {
  flex: 1;
  accent-color: var(--accent);
}

.allowance output {
  min-width: 104px;
  font-weight: 600;
  text-align: right;
}

.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.chip {
  padding: 6px 12px;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: var(--panel);
  color: var(--text-soft);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
}

.chip:hover {
  border-color: var(--accent);
}

.chip small {
  color: var(--muted);
}

.chip.on {
  border-color: var(--accent);
  background: var(--accent);
  color: var(--accent-ink);
}

.chip.on small {
  color: rgba(255, 255, 255, 0.8);
}

footer {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 14px 16px 16px;
}

.alert-button {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 9px;
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--panel);
  color: var(--text-soft);
  font: inherit;
  font-size: 14px;
  cursor: pointer;
}

.alert-button:hover {
  border-color: var(--accent);
}

.alert-button i {
  color: var(--accent);
}

.alert-button small {
  display: flex;
  gap: 4px;
  padding: 1px 7px;
  border-radius: 999px;
  background: var(--accent-soft);
  color: var(--accent);
  font-size: 11px;
  font-weight: 600;
}

.primary {
  width: 100%;
  padding: 11px;
  border: none;
  border-radius: 8px;
  background: var(--accent);
  color: var(--accent-ink);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.link {
  border: none;
  background: none;
  color: var(--accent);
  font: inherit;
  cursor: pointer;
}
</style>
