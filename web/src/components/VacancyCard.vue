<script setup>
import { ref, computed, watch, onMounted, nextTick } from 'vue';
import { auth } from '@/auth';
import { applications, saveApplication, removeApplication } from '@/applications';
import { VERIFICATION_LEVELS, VACANCY_TYPES, START_PERIODS, WORK_MODES, STATUSES, TRAVEL_MODES } from '@/labels';
import { travel, formatMinutes } from '@/travel';
import { shareUrl } from '@/urlState';
import { timeAgo, formatDate, deadlineText } from '@/format';
import ApplyModal from '@/components/ApplyModal.vue';
import LetterCheckModal from '@/components/LetterCheckModal.vue';
import { requirePass, passEnabled } from '@/pass';
import { trackVacancy } from '@/analytics';

const props = defineProps({
  vacancy: { type: Object, required: true },
  companyName: { type: String, required: true },
  // Vestigingen waar je deze stage loopt
  locations: { type: Array, required: true },
  open: { type: Boolean, default: false },
});
const emit = defineEmits(['toggle', 'report', 'login-required']);

const showApply = ref(false);
// "Nog 3 dagen" / "Tot 15 jan" (urgent = binnen een week)
const deadline = computed(() => deadlineText(props.vacancy.apply_deadline));
const showCheck = ref(false);

// Brief- en CV-check (Stagepas): eerst inloggen, dan de pas
function openCheck() {
  if (!auth.user) {
    emit('login-required');
    return;
  }
  if (requirePass('letter')) showCheck.value = true;
}

const card = ref(null);
const saving = ref(false);
const shareMessage = ref('');

const application = computed(() => applications[props.vacancy.id]);

// "Hoofdvestiging, Utrecht" + reistijd als de student een vertrekpunt heeft ingesteld
const locationList = computed(() =>
  props.locations.map(address => ({
    id: address.id,
    text: address.name ? `${address.name}, ${address.city}` : address.city,
    travel: travel.origin && address.id in travel.minutes ? formatMinutes(travel.minutes[address.id]) : null,
  }))
);

// Uitleg bij het keurmerk (alleen als tooltip, zodat de kaart kort blijft)
const checkTooltip = computed(() => {
  const v = props.vacancy;
  if (!v.verified_at) return 'Ons team heeft deze vacature nog niet gecontroleerd.';
  const when = `Ons team zag op ${formatDate(v.verified_at)} dat deze vacature nog online stond.`;
  if (v.verification_level === 'gold') return `${when} Goud: gecontroleerd in de laatste 14 dagen.`;
  if (v.verification_level === 'silver') return `${when} Zilver: gecontroleerd in de laatste 30 dagen.`;
  return `${when} Check bij het bedrijf of hij nog open staat.`;
});

// Opengeklapt via een gedeelde link of "Mijn stages"? Dan in beeld scrollen.
async function scrollIntoView() {
  await nextTick();
  card.value?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}
// Opengeklapt = bekeken (één keer per bezoek geteld, zie analytics.js)
function opened() {
  scrollIntoView();
  trackVacancy(props.vacancy, 'view');
}
watch(() => props.open, open => open && opened());
onMounted(() => props.open && opened());

function openApply() {
  showApply.value = true;
  trackVacancy(props.vacancy, 'click');
}

async function toggleSaved() {
  if (!auth.user) {
    emit('login-required');
    return;
  }
  saving.value = true;
  try {
    if (application.value) await removeApplication(props.vacancy.id);
    else await saveApplication(props.vacancy.id);
  } finally {
    saving.value = false;
  }
}

function changeStatus(event) {
  saveApplication(props.vacancy.id, { status: event.target.value });
}

async function share() {
  const url = shareUrl(props.vacancy);
  try {
    if (navigator.share) {
      await navigator.share({ title: props.vacancy.title, url });
      return;
    }
    await navigator.clipboard.writeText(url);
    shareMessage.value = 'Link gekopieerd!';
  } catch {
    // Delen geannuleerd of klembord geblokkeerd: laat de link zien om zelf te kopiëren
    shareMessage.value = url;
  }
}
</script>

<template>
  <article ref="card" class="vacancy" :class="[props.vacancy.verification_level, { open: props.open }]">
    <!-- Keurmerk-strook: altijd zichtbaar, ook als de kaart dicht is -->
    <!-- De volledige uitleg staat in de tooltip, zodat de strook op één regel past -->
    <div class="check" :title="checkTooltip">
      <template v-if="props.vacancy.verification_level">
        <i class="bi bi-award-fill"></i>
        <span class="level">{{ VERIFICATION_LEVELS[props.vacancy.verification_level] }}</span>
        <span class="check-text">Gecontroleerd {{ timeAgo(props.vacancy.verified_at) }}</span>
      </template>
      <template v-else>
        <i class="bi bi-hourglass-split"></i>
        <span class="check-text">{{ props.vacancy.verified_at ? `Gecontroleerd ${timeAgo(props.vacancy.verified_at)}` : 'Nog niet gecontroleerd' }}</span>
      </template>
    </div>

    <button class="summary" :aria-expanded="props.open" @click="emit('toggle')">
      <span class="badges">
        <span class="type" :class="props.vacancy.type">{{ VACANCY_TYPES[props.vacancy.type] }}</span>
        <span v-if="props.vacancy.direct_apply" class="direct"><i class="bi bi-send"></i> Direct solliciteren</span>
        <span v-if="application" class="saved"><i class="bi bi-bookmark-fill"></i> {{ STATUSES[application.status] }}</span>
      </span>
      <strong class="title">{{ props.vacancy.title }}</strong>
      <span class="facts-row">
        <span><i class="bi bi-people"></i> {{ props.vacancy.places === 1 ? '1 plek' : `${props.vacancy.places} plekken` }}</span>
        <span><i class="bi bi-laptop"></i> {{ WORK_MODES[props.vacancy.work_mode] }}</span>
        <span><i class="bi bi-cash-coin"></i> {{ props.vacancy.allowance ? `€ ${props.vacancy.allowance} p/m` : 'Geen vergoeding' }}</span>
        <span v-if="deadline" class="deadline" :class="{ urgent: deadline.urgent }"><i class="bi bi-alarm"></i> {{ deadline.text }}</span>
      </span>
      <!-- Opleidingsniveaus als labels, zodat je meteen ziet of de stage bij je past -->
      <span v-if="props.vacancy.levels.length" class="level-tags">
        <i class="bi bi-mortarboard"></i>
        <span v-for="level in props.vacancy.levels" :key="level.slug">{{ level.name }}</span>
      </span>
      <span class="locations">
        <span v-for="location in locationList" :key="location.id" class="location">
          <i class="bi bi-geo-alt"></i> {{ location.text }}
          <span v-if="location.travel" class="travel-time">
            <i class="bi" :class="TRAVEL_MODES[travel.mode].icon"></i> {{ location.travel }}
          </span>
        </span>
      </span>
      <i class="bi chevron" :class="props.open ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
    </button>

    <div v-if="props.open" class="details">

      <template v-if="props.vacancy.description">
        <h4>De opdracht</h4>
        <p class="description">{{ props.vacancy.description }}</p>
      </template>

      <dl class="specs">
        <template v-if="props.vacancy.levels.length">
          <dt>Niveau</dt>
          <dd class="tags">
            <span v-for="level in props.vacancy.levels" :key="level.slug">{{ level.name }}</span>
          </dd>
        </template>
        <template v-if="props.vacancy.apply_deadline">
          <dt>Solliciteren</dt>
          <dd>Tot en met {{ formatDate(props.vacancy.apply_deadline) }}</dd>
        </template>
        <template v-if="props.vacancy.start_periods.length">
          <dt>Start</dt>
          <dd>{{ props.vacancy.start_periods.map(period => START_PERIODS[period]).join(' of ') }}</dd>
        </template>
        <template v-if="props.vacancy.tags.length">
          <dt>Technieken</dt>
          <dd class="tags">
            <span v-for="tag in props.vacancy.tags" :key="tag.slug">{{ tag.name }}</span>
          </dd>
        </template>
      </dl>

      <!-- Direct solliciteren via onze site, als het bedrijf dat heeft aangezet -->
      <button v-if="props.vacancy.direct_apply" type="button" class="primary-link" @click="openApply">
        <i class="bi bi-send"></i> Direct solliciteren
      </button>
      <a
        v-if="props.vacancy.url"
        :class="props.vacancy.direct_apply ? 'secondary-link' : 'primary-link'"
        :href="props.vacancy.url"
        target="_blank"
        rel="noopener"
        @click="trackVacancy(props.vacancy, 'click')"
      >
        {{ props.vacancy.direct_apply ? 'Bekijk de vacature op de website' : 'Bekijk en solliciteer op de website' }}
        <i class="bi bi-box-arrow-up-right"></i>
      </a>

      <button v-if="passEnabled && !auth.user?.is_company" type="button" class="check-link" @click="openCheck">
        <i class="bi bi-file-earmark-check"></i>
        <span>Check je brief en CV voor deze vacature</span>
        <small v-if="!auth.user?.has_pass"><i class="bi bi-stars"></i> Stagepas</small>
      </button>

      <LetterCheckModal
        v-if="showCheck"
        :vacancy="props.vacancy"
        :company-name="props.companyName"
        @close="showCheck = false"
      />

      <ApplyModal
        v-if="showApply"
        :vacancy="props.vacancy"
        :company-name="props.companyName"
        @close="showApply = false"
        @login-required="showApply = false; emit('login-required')"
      />

      <div class="actions">
        <button class="action" :class="{ active: application }" :disabled="saving" @click="toggleSaved">
          <i class="bi" :class="application ? 'bi-bookmark-fill' : 'bi-bookmark'"></i>
          {{ application ? 'Bewaard' : 'Bewaren' }}
        </button>
        <select
          v-if="application"
          class="action"
          :value="application.status"
          aria-label="Status van je sollicitatie"
          @change="changeStatus"
        >
          <option v-for="(label, value) in STATUSES" :key="value" :value="value">{{ label }}</option>
        </select>
        <button class="action" @click="share">
          <i class="bi bi-share"></i> Delen
        </button>
        <button class="action report" title="Meld deze vacature" @click="emit('report')">
          <i class="bi bi-flag"></i> Melden
        </button>
      </div>
      <p v-if="shareMessage" class="share-message">{{ shareMessage }}</p>
    </div>
  </article>
</template>

<style scoped>
.vacancy {
  overflow: hidden;
  border: 1px solid var(--border);
  border-radius: 12px;
}

.vacancy + .vacancy {
  margin-top: 12px;
}

.vacancy.gold {
  border-color: var(--gold-border);
}

.vacancy.silver {
  border-color: var(--silver-border);
}

.vacancy.open {
  border-color: var(--accent);
}

/* Keurmerk-strook */
.check {
  display: flex;
  align-items: center;
  gap: 7px;
  padding: 6px 14px;
  background: var(--surface-hover);
  color: var(--muted);
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

/* Altijd één regel; past het echt niet, dan "…" */
.check-text {
  overflow: hidden;
  text-overflow: ellipsis;
}

.vacancy.gold .check {
  background: var(--gold-bg);
  color: var(--gold);
}

.vacancy.silver .check {
  background: var(--silver-bg);
  color: var(--silver);
}

/* "GOUD" / "ZILVER" als klein label in de strook */
.level {
  padding: 1px 7px;
  border-radius: 4px;
  font-size: 11px;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.gold .level {
  background: var(--gold);
  color: #3a2a00;
}

.silver .level {
  background: var(--silver);
  color: #1d232a;
}

.check i {
  font-size: 15px;
}

.summary {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 8px;
  width: 100%;
  padding: 12px 40px 14px 14px;
  border: none;
  background: none;
  color: var(--text);
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.summary:hover {
  background: var(--surface-hover);
}

.badges {
  display: flex;
  align-items: center;
  gap: 8px;
}

.type {
  padding: 2px 8px;
  border-radius: 4px;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.type.work_placement {
  background: var(--type-work-placement);
  color: #2e1065;
}

.type.graduation {
  background: var(--type-graduation);
  color: #4a2c00;
}

.saved {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: var(--accent-light);
}

.title {
  font-size: 16px;
  line-height: 1.35;
}

.facts-row {
  display: flex;
  flex-wrap: wrap;
  gap: 4px 14px;
  font-size: 13px;
  color: var(--text-soft);
}

.facts-row span,
.location {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 5px;
}

.locations {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

/* Reistijd vanaf het vertrekpunt van de student */
.travel-time {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-left: 4px;
  padding: 0 7px;
  border-radius: 10px;
  background: var(--accent-soft);
  color: var(--accent-light);
  font-weight: 600;
}

.locations .travel-time i {
  color: var(--accent-light);
}

.facts-row i,
.locations i {
  color: var(--muted);
}

/* Sollicitatiedeadline binnen een week: rood en vet */
.facts-row .deadline.urgent,
.facts-row .deadline.urgent i {
  color: var(--danger);
  font-weight: 600;
}

.locations {
  font-size: 13px;
  color: var(--muted);
}

/* Opleidingsniveaus op de ingeklapte kaart */
.level-tags {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px;
}

.level-tags i {
  margin-right: 2px;
  color: var(--muted);
  font-size: 13px;
}

.level-tags span {
  padding: 1px 7px;
  border-radius: 4px;
  background: var(--surface-hover);
  color: var(--text-soft);
  font-size: 12px;
}

.chevron {
  position: absolute;
  top: 14px;
  right: 14px;
  color: var(--muted);
}

/* Uitgeklapt */
.details {
  padding: 4px 14px 16px;
  border-top: 1px solid var(--border);
}

h4 {
  margin: 16px 0 6px;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--muted);
}

.description {
  margin: 0;
  font-size: 14px;
  line-height: 1.6;
  color: var(--text-soft);
}

.specs {
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 8px 16px;
  margin: 16px 0 0;
  font-size: 14px;
}

.specs dt {
  color: var(--muted);
}

.specs dd {
  margin: 0;
  color: var(--text-soft);
}

.tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.tags span {
  padding: 2px 8px;
  border-radius: 6px;
  background: var(--surface-hover);
  color: var(--text);
  font-size: 13px;
}

.primary-link {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 18px;
  padding: 11px;
  border: none;
  border-radius: 8px;
  background: var(--accent);
  color: var(--accent-ink);
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}

button.primary-link {
  width: 100%;
}

.primary-link:hover {
  filter: brightness(1.1);
}

/* Website-link als er ook "direct solliciteren" is */
.secondary-link {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 8px;
  padding: 10px;
  border: 1px solid var(--border);
  border-radius: 8px;
  color: var(--text-soft);
  font-size: 14px;
  text-decoration: none;
}

.secondary-link:hover {
  background: var(--surface-hover);
}

/* Label "Direct solliciteren" op de ingeklapte kaart */
.direct {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 1px 7px;
  border: 1px solid var(--accent);
  border-radius: 4px;
  color: var(--accent-light);
  font-size: 11px;
  font-weight: 700;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 12px;
}

.action {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 14px;
  border: 1px solid var(--border);
  border-radius: 999px;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 14px;
  cursor: pointer;
}

.action:hover {
  background: var(--surface-hover);
}

.action.active {
  border-color: var(--accent);
  background: var(--accent);
}

select.action {
  appearance: auto;
  background: var(--surface);
}

.check-link {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  margin-top: 8px;
  padding: 10px 12px;
  border: 1px dashed var(--border);
  border-radius: 10px;
  background: transparent;
  color: var(--text-soft);
  font: inherit;
  font-size: 14px;
  text-align: left;
  cursor: pointer;
}

.check-link:hover {
  border-color: var(--accent);
  color: var(--text);
}

.check-link > i {
  color: var(--accent-light);
}

.check-link span {
  flex: 1;
}

.check-link small {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--accent-soft);
  color: var(--accent-light);
  font-size: 12px;
  font-weight: 600;
}

.share-message {
  margin: 8px 0 0;
  font-size: 13px;
  color: var(--muted);
  word-break: break-all;
}

</style>
