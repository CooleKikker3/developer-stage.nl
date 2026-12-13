<script setup>
import { ref, computed, watch } from 'vue';
import VacancyCard from '@/components/VacancyCard.vue';
import CompanyReviews from '@/components/CompanyReviews.vue';
import ReportDialog from '@/components/ReportDialog.vue';
import { auth } from '@/auth';
import { shareUrl } from '@/urlState';
import { travel, fastestTo, formatMinutes } from '@/travel';
import { TRAVEL_MODES, COMPANY_TYPES, VACANCY_TYPES } from '@/labels';

const props = defineProps({
  company: { type: Object, default: null },
  // Vacatures die bij de zoekterm en filters passen
  matchingVacancyIds: { type: Set, required: true },
  openVacancyId: { type: Number, default: null },
});
const emit = defineEmits(['close', 'open-vacancy', 'login-required']);

const tab = ref('vacancies'); // vacancies, about, reviews, contact
const shareMessage = ref('');
const showVerificationInfo = ref(false);

// Laatst getoonde bedrijf onthouden, zodat de inhoud niet verdwijnt
// terwijl de sidebar dichtschuift.
const shown = ref(null);
watch(() => props.company, (company, previous) => {
  if (company) shown.value = company;
  if (company?.slug !== previous?.slug) {
    tab.value = 'vacancies';
    shareMessage.value = '';
    showVerificationInfo.value = false;
  }
});

// Vacature geopend via een link of "Mijn stages"? Dan naar het tabblad Vacatures.
watch(() => props.openVacancyId, id => {
  if (id) tab.value = 'vacancies';
});

const addresses = computed(() => shown.value?.addresses ?? []);
const contactPersons = computed(() => shown.value?.contact_persons ?? []);
const general = computed(() => shown.value?.general_contact ?? {});

const phones = computed(() => [general.value.phone_1, general.value.phone_2].filter(Boolean));

const links = computed(() => [
  { key: 'website', icon: 'bi-globe', label: 'Website' },
  { key: 'linkedin', icon: 'bi-linkedin', label: 'LinkedIn' },
  { key: 'instagram', icon: 'bi-instagram', label: 'Instagram' },
  { key: 'facebook', icon: 'bi-facebook', label: 'Facebook' },
].filter(link => general.value[link.key]));

const hasContact = computed(() =>
  phones.value.length > 0 || general.value.email || links.value.length > 0 || contactPersons.value.length > 0
);

const cities = computed(() => [...new Set(addresses.value.map(address => address.city))].join(', '));

// Kortste reistijd naar een vestiging van dit bedrijf (als er een vertrekpunt is)
const fastest = computed(() => (travel.origin ? fastestTo(addresses.value) : null));

// Bedrijfsportaal (Laravel), voor "Werk je hier? Claim dit bedrijf"
const COMPANY_PORTAL_URL = import.meta.env.VITE_COMPANY_PORTAL_URL ?? 'http://127.0.0.1:8000/bedrijf';

// Eerst de vacatures die bij je filters passen, daarna de rest
const vacancies = computed(() => shown.value?.vacancies ?? []);
const matching = computed(() => vacancies.value.filter(vacancy => props.matchingVacancyIds.has(vacancy.id)));
const others = computed(() => vacancies.value.filter(vacancy => !props.matchingVacancyIds.has(vacancy.id)));

const goldCount = computed(() => vacancies.value.filter(vacancy => vacancy.verification_level === 'gold').length);
const silverCount = computed(() => vacancies.value.filter(vacancy => vacancy.verification_level === 'silver').length);
const verifiedCount = computed(() => goldCount.value + silverCount.value);

// Kleur van de keurmerk-balk: goud als alles goud is, zilver als alles minstens zilver is
const verificationClass = computed(() => {
  if (!vacancies.value.length || verifiedCount.value < vacancies.value.length) return null;
  return goldCount.value === vacancies.value.length ? 'gold' : 'silver';
});

const tabs = computed(() => [
  { key: 'vacancies', label: 'Vacatures', count: vacancies.value.length },
  { key: 'about', label: 'Over' },
  { key: 'reviews', label: 'Reviews', count: shown.value?.rating.count || null },
  { key: 'contact', label: 'Contact', hidden: !hasContact.value },
].filter(t => !t.hidden));

// Vestigingen waar een vacature plaatsvindt. Geen vestiging gekoppeld = alle vestigingen.
function locationsOf(vacancy) {
  const linked = addresses.value.filter(address => vacancy.address_ids.includes(address.id));
  return linked.length ? linked : addresses.value;
}

function vacancyCountAt(address) {
  return vacancies.value.filter(vacancy => locationsOf(vacancy).includes(address)).length;
}

// Melden kan alleen ingelogd (tegen spam)
const reportTarget = ref(null);

function reportCompany() {
  openReport({ type: 'company', path: `/companies/${shown.value.slug}`, name: shown.value.name });
}

function reportVacancy(vacancy) {
  openReport({ type: 'vacancy', path: `/vacancies/${vacancy.id}`, name: vacancy.title });
}

function openReport(target) {
  if (!auth.user) {
    emit('login-required');
    return;
  }
  reportTarget.value = target;
}

function toggleVacancy(id) {
  emit('open-vacancy', props.openVacancyId === id ? null : id);
}

// Deelt alleen het bedrijf, niet je eigen zoekterm en filters
async function share() {
  const url = shareUrl(shown.value);
  try {
    if (navigator.share) {
      await navigator.share({ title: shown.value.name, url });
      return;
    }
    await navigator.clipboard.writeText(url);
    shareMessage.value = 'Link gekopieerd!';
  } catch {
    // Delen geannuleerd of klembord geblokkeerd: laat de link zien om zelf te kopiëren
    shareMessage.value = url;
  }
}

// "06-26869897" -> "tel:0626869897"
function telLink(phone) {
  return 'tel:' + phone.replace(/[^\d+]/g, '');
}
</script>

<template>
  <aside class="sidebar" :class="{ open: props.company }" :inert="!props.company">
    <div class="inner" v-if="shown">
      <!-- KOP: naam en kerncijfers -->
      <header>
        <div class="title-row">
          <h2>{{ shown.name }}</h2>
          <div class="header-buttons">
            <button class="icon-button" aria-label="Deel dit bedrijf" title="Deel dit bedrijf" @click="share">
              <i class="bi bi-share"></i>
            </button>
            <button class="icon-button" aria-label="Meld dit bedrijf" title="Meld dit bedrijf" @click="reportCompany">
              <i class="bi bi-flag"></i>
            </button>
            <button class="icon-button" aria-label="Sluiten" title="Sluiten" @click="emit('close')">
              <i class="bi bi-x-lg"></i>
            </button>
          </div>
        </div>
        <p v-if="shareMessage" class="share-message">{{ shareMessage }}</p>

        <ul class="key-facts">
          <li v-if="shown.company_type" class="company-type">
            <i class="bi" :class="shown.company_type === 'software_company' ? 'bi-code-slash' : 'bi-building'"></i>
            {{ COMPANY_TYPES[shown.company_type] }}
          </li>
          <li v-if="shown.recognized_training_company" class="company-type" title="Erkend door SBB: mbo-studenten kunnen hier hun stage (BPV) lopen">
            <i class="bi bi-patch-check-fill"></i> Erkend leerbedrijf
          </li>
          <li v-if="shown.rating.count">
            <button class="fact-link" @click="tab = 'reviews'">
              <i class="bi bi-star-fill star"></i>
              <strong>{{ shown.rating.average.toString().replace('.', ',') }}</strong>
              ({{ shown.rating.count }})
            </button>
          </li>
          <li>
            <i class="bi bi-briefcase"></i>
            {{ shown.vacancies_last_year }} {{ shown.vacancies_last_year === 1 ? 'vacature' : 'vacatures' }} dit jaar
          </li>
          <li v-if="cities">
            <i class="bi bi-geo-alt"></i>
            {{ cities }}
          </li>
          <li v-if="fastest != null" class="travel">
            <i class="bi" :class="TRAVEL_MODES[travel.mode].icon"></i>
            {{ formatMinutes(fastest) }}
          </li>
          <li v-if="shown.is_claimed" class="claimed" title="Het bedrijf houdt dit profiel zelf bij">
            <i class="bi bi-person-check"></i> Beheerd door het bedrijf
          </li>
        </ul>

        <!-- KEURMERK: ons team controleert elke vacature met de hand (zonder vacatures niets te tonen) -->
        <div v-if="vacancies.length" class="verification" :class="verificationClass">
          <i class="bi bi-award-fill"></i>
          <div>
            <strong v-if="verifiedCount === vacancies.length">
              {{ vacancies.length === 1 ? 'Deze vacature is' : `Alle ${vacancies.length} vacatures zijn` }}
              handmatig gecontroleerd
            </strong>
            <strong v-else>{{ verifiedCount }} van {{ vacancies.length }} vacatures handmatig gecontroleerd</strong>
            <span v-if="verifiedCount" class="medals">
              <span v-if="goldCount" class="medal gold">{{ goldCount }}× goud</span>
              <span v-if="silverCount" class="medal silver">{{ silverCount }}× zilver</span>
            </span>
            <button class="info-toggle" :aria-expanded="showVerificationInfo" @click="showVerificationInfo = !showVerificationInfo">
              {{ showVerificationInfo ? 'Minder' : 'Wat betekent dit?' }}
            </button>
            <p v-if="showVerificationInfo">
              Ons team kijkt elke vacature regelmatig met de hand na: staat hij nog echt online bij het bedrijf?
              Zo solliciteer je niet op vacatures die allang vervuld zijn.
              <br /><strong class="gold-text">Goud</strong> = gecontroleerd in de laatste 14 dagen.
              <br /><strong class="silver-text">Zilver</strong> = gecontroleerd in de laatste 30 dagen.
            </p>
          </div>
        </div>
      </header>

      <!-- TABBLADEN -->
      <nav class="tabs" role="tablist">
        <button
          v-for="t in tabs"
          :key="t.key"
          role="tab"
          :aria-selected="tab === t.key"
          :class="{ active: tab === t.key }"
          @click="tab = t.key"
        >
          {{ t.label }}
          <span v-if="t.count" class="count">{{ t.count }}</span>
        </button>
      </nav>

      <div class="content" role="tabpanel">
        <!-- Vacatures -->
        <template v-if="tab === 'vacancies'">
          <VacancyCard
            v-for="vacancy in matching"
            :key="vacancy.id"
            :vacancy="vacancy"
            :company-name="shown.name"
            :locations="locationsOf(vacancy)"
            :open="props.openVacancyId === vacancy.id"
            @toggle="toggleVacancy(vacancy.id)"
            @report="reportVacancy(vacancy)"
            @login-required="emit('login-required')"
          />
          <p v-if="!vacancies.length" class="hint">
            {{ shown.name }} heeft op dit moment geen stagevacatures. Bij <button class="link" @click="tab = 'about'">Over</button>
            vind je meer over het bedrijf.
          </p>
          <p v-else-if="!matching.length" class="hint">Geen vacatures die passen bij je filters.</p>

          <template v-if="others.length">
            <h3 class="others-title">Past niet bij je filters <span class="count">{{ others.length }}</span></h3>
            <div class="others">
              <VacancyCard
                v-for="vacancy in others"
                :key="vacancy.id"
                :vacancy="vacancy"
                :company-name="shown.name"
                :locations="locationsOf(vacancy)"
                :open="props.openVacancyId === vacancy.id"
                @toggle="toggleVacancy(vacancy.id)"
                @report="reportVacancy(vacancy)"
                @login-required="emit('login-required')"
              />
            </div>
          </template>

          <template v-if="shown.past_vacancies?.length">
            <h3>Eerdere vacatures <span class="count">{{ shown.past_vacancies.length }}</span></h3>
            <ul class="past">
              <li v-for="vacancy in shown.past_vacancies" :key="vacancy.id">
                <span>{{ vacancy.title }}</span>
                <small>{{ VACANCY_TYPES[vacancy.type] }} · {{ vacancy.year }}</small>
              </li>
            </ul>
          </template>
        </template>

        <!-- Over het bedrijf -->
        <template v-else-if="tab === 'about'">
          <p v-if="shown.description" class="description">{{ shown.description }}</p>
          <p v-else class="hint">Dit bedrijf heeft nog geen beschrijving.</p>

          <h3>Vestigingen</h3>
          <ul class="list">
            <li v-for="address in addresses" :key="address.id">
              <i class="bi bi-geo-alt"></i>
              <div>
                <strong v-if="address.name">{{ address.name }}</strong>
                <span>{{ address.address_line_1 }}</span>
                <span v-if="address.address_line_2">{{ address.address_line_2 }}</span>
                <span>{{ address.zip_code }} {{ address.city }}</span>
                <small>
                  {{ vacancyCountAt(address) === 1 ? '1 vacature' : `${vacancyCountAt(address)} vacatures` }}
                  <template v-if="travel.origin && address.id in travel.minutes">
                    · <i class="bi" :class="TRAVEL_MODES[travel.mode].icon"></i> {{ formatMinutes(travel.minutes[address.id]) }}
                  </template>
                </small>
              </div>
            </li>
          </ul>


          <p v-if="!shown.is_claimed" class="claim">
            <i class="bi bi-building-check"></i>
            <span>
              Werk je bij {{ shown.name }}?
              <a :href="`${COMPANY_PORTAL_URL}/register`" target="_blank" rel="noopener">Claim dit bedrijf</a>
              en houd je vacatures zelf bij.
            </span>
          </p>
        </template>

        <!-- Reviews -->
        <CompanyReviews
          v-else-if="tab === 'reviews'"
          :company="shown"
          @login-required="emit('login-required')"
        />

        <!-- Contact -->
        <template v-else-if="tab === 'contact'">
          <template v-if="phones.length || general.email || links.length">
            <h3>Algemeen</h3>
            <ul class="list">
              <li v-for="phone in phones" :key="phone">
                <i class="bi bi-telephone"></i>
                <a :href="telLink(phone)">{{ phone }}</a>
              </li>
              <li v-if="general.email">
                <i class="bi bi-envelope"></i>
                <a :href="'mailto:' + general.email">{{ general.email }}</a>
              </li>
            </ul>
            <div v-if="links.length" class="socials">
              <a
                v-for="link in links"
                :key="link.key"
                :href="general[link.key]"
                target="_blank"
                rel="noopener"
                :aria-label="link.label"
                :title="link.label"
              >
                <i class="bi" :class="link.icon"></i>
              </a>
            </div>
          </template>

          <template v-if="contactPersons.length">
            <h3>Contactpersonen</h3>
            <ul class="list">
              <li v-for="person in contactPersons" :key="person.email || person.name">
                <i class="bi bi-person"></i>
                <div>
                  <strong>{{ person.name }}</strong>
                  <span v-if="person.job_title" class="job-title">{{ person.job_title }}</span>
                  <a v-if="person.email" :href="'mailto:' + person.email">{{ person.email }}</a>
                  <a v-if="person.phone" :href="telLink(person.phone)">{{ person.phone }}</a>
                </div>
              </li>
            </ul>
          </template>
        </template>
      </div>
    </div>

    <ReportDialog v-if="reportTarget" :target="reportTarget" @close="reportTarget = null" />
  </aside>
</template>

<style scoped>
.sidebar {
  flex-shrink: 0;
  width: 0;
  background: var(--surface);
  color: var(--text);
  overflow: hidden;
  transition: width 0.4s ease;
}

.sidebar.open {
  width: var(--sidebar-width);
}

/* Vaste breedte, zodat de tekst niet herschikt tijdens het open/dichtschuiven */
.inner {
  display: flex;
  flex-direction: column;
  width: var(--sidebar-width);
  height: 100%;
}

/* ---------- Kop ---------- */

header {
  padding: 20px 24px 16px;
}

.title-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

h2 {
  margin: 4px 0 0;
  font-size: 24px;
  line-height: 1.25;
}

.header-buttons {
  display: flex;
  flex-shrink: 0;
}

.icon-button {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: none;
  border-radius: 50%;
  background: transparent;
  color: var(--text);
  font-size: 17px;
  cursor: pointer;
}

.icon-button:hover {
  background: var(--surface-hover);
}

.share-message {
  margin: 6px 0 0;
  font-size: 13px;
  color: var(--muted);
  word-break: break-all;
}

.key-facts {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 16px;
  margin: 10px 0 0;
  padding: 0;
  list-style: none;
  font-size: 14px;
  color: var(--text-soft);
}

.key-facts li {
  display: flex;
  align-items: center;
  gap: 6px;
}

.key-facts i {
  color: var(--muted);
}

.key-facts .star {
  color: var(--star);
}

.key-facts .travel,
.key-facts .travel i {
  color: var(--accent-light);
  font-weight: 600;
}

.key-facts .company-type {
  padding: 1px 8px;
  border-radius: 999px;
  background: var(--accent-soft);
  color: var(--accent);
  font-weight: 600;
}

.key-facts .company-type i {
  color: var(--accent);
}

.key-facts .claimed,
.key-facts .claimed i {
  color: var(--text-soft);
}

.hint .link {
  padding: 0;
  border: 0;
  background: none;
  color: var(--accent-light);
  font: inherit;
  cursor: pointer;
}

.claim {
  display: flex;
  gap: 10px;
  margin: 24px 0 0;
  padding: 12px 14px;
  border: 1px dashed var(--border);
  border-radius: 10px;
  font-size: 13px;
  line-height: 1.5;
  color: var(--text-soft);
}

.claim i {
  color: var(--muted);
}

.fact-link {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 0;
  border: none;
  background: none;
  color: inherit;
  font: inherit;
  cursor: pointer;
}

.fact-link:hover {
  text-decoration: underline;
}

.fact-link strong {
  color: var(--text);
}

/* Keurmerk-balk */
.verification {
  display: flex;
  gap: 12px;
  margin-top: 16px;
  padding: 12px 14px;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: var(--surface-hover);
  font-size: 14px;
}

.verification > i {
  font-size: 22px;
  line-height: 1;
  color: var(--muted);
}

.verification.gold {
  border-color: var(--gold-border);
  background: var(--gold-bg);
}

.verification.silver {
  border-color: var(--silver-border);
  background: var(--silver-bg);
}

.verification.gold > i,
.verification.gold > div > strong {
  color: var(--gold);
}

.verification.silver > i,
.verification.silver > div > strong {
  color: var(--silver);
}

.medals {
  display: flex;
  gap: 6px;
  margin-top: 4px;
}

.medal {
  padding: 1px 8px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 700;
}

.medal.gold {
  background: var(--gold);
  color: #3a2a00;
}

.medal.silver {
  background: var(--silver);
  color: #1d232a;
}

.gold-text {
  color: var(--gold);
}

.silver-text {
  color: var(--silver);
}

.verification div {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 2px;
}

.verification p {
  margin: 6px 0 0;
  font-size: 13px;
  line-height: 1.5;
  color: var(--text-soft);
}

.info-toggle {
  padding: 0;
  border: none;
  background: none;
  color: var(--text-soft);
  font: inherit;
  font-size: 13px;
  text-decoration: underline;
  cursor: pointer;
}

/* ---------- Tabbladen ---------- */

.tabs {
  display: flex;
  padding: 0 16px;
  border-bottom: 1px solid var(--border);
}

.tabs button {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 12px 10px;
  border: none;
  border-bottom: 2px solid transparent;
  background: none;
  color: var(--muted);
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}

.tabs button:hover {
  color: var(--text);
}

.tabs button.active {
  border-bottom-color: var(--accent);
  color: var(--text);
}

.count {
  padding: 0 7px;
  border-radius: 8px;
  background: var(--surface-hover);
  color: var(--text);
  font-size: 12px;
  line-height: 18px;
}

/* ---------- Inhoud ---------- */

.content {
  flex: 1;
  overflow-y: auto;
  padding: 16px 24px 24px;
  /* Ruimte voor de scrollbar altijd vrijhouden, anders verspringt alles als hij verschijnt */
  scrollbar-gutter: stable;
  scrollbar-width: thin;
  scrollbar-color: var(--border) transparent;
}

h3 {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 24px 0 10px;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--muted);
}

.content > h3:first-child {
  margin-top: 0;
}

.description {
  margin: 0;
  font-size: 15px;
  line-height: 1.6;
  color: var(--text-soft);
}

.hint {
  margin: 0;
  font-size: 14px;
  color: var(--muted);
}

/* Vacatures die niet bij je filters passen wat minder opvallend */
.others :deep(.vacancy:not(.open)) {
  opacity: 0.6;
}

/* Eerdere vacatures: alleen titel, soort en jaar */
.past {
  margin: 0;
  padding: 0;
  list-style: none;
}

.past li {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 8px 0;
  border-top: 1px solid var(--border);
  font-size: 14px;
  color: var(--text-soft);
}

.past small {
  flex-shrink: 0;
  color: var(--muted);
  font-size: 13px;
}

.list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.list li {
  display: flex;
  gap: 12px;
  font-size: 14px;
  line-height: 1.5;
}

.list li + li {
  margin-top: 12px;
}

.list li > i {
  color: var(--muted);
}

.list li > div {
  display: flex;
  flex-direction: column;
}

.list span {
  color: var(--text-soft);
}

.list .job-title {
  margin-bottom: 2px;
  color: var(--muted);
  font-size: 13px;
}

.list small {
  color: var(--muted);
  font-size: 13px;
}

a {
  color: var(--accent-light);
  text-decoration: none;
}

a:hover {
  text-decoration: underline;
}

.socials {
  display: flex;
  gap: 8px;
  margin-top: 16px;
}

.socials a {
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: var(--surface-hover);
  color: var(--text);
  font-size: 16px;
}

.socials a:hover {
  background: var(--accent);
  text-decoration: none;
}

/* Mobiel: sidebar ligt over de kaart heen in plaats van ernaast */
@media (max-width: 700px) {
  .sidebar {
    position: absolute;
    inset: 0 auto 0 0;
    z-index: 20;
  }

  .sidebar.open,
  .inner {
    width: 100vw;
  }
}
</style>
