<script setup>
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue';
import Map from '@/components/Map.vue';
import Sidebar from '@/components/Sidebar.vue';
import SearchBar from '@/components/SearchBar.vue';
import FilterPanel from '@/components/FilterPanel.vue';
import UserMenu from '@/components/UserMenu.vue';
import AuthModal from '@/components/AuthModal.vue';
import MyInternships from '@/components/MyInternships.vue';
import PostVacancyModal from '@/components/PostVacancyModal.vue';
import CompanyBanner from '@/components/CompanyBanner.vue';
import { api } from '@/api';
import { restoreSession } from '@/auth';
import { readUrl, writeUrl, resolveLanding, pathOf, emptyFilters } from '@/urlState';
import { travel, fastestTo } from '@/travel';
import { setPageMeta, metaFor, SITE_META, LOADED_META } from '@/seo';
import TravelPanel from '@/components/TravelPanel.vue';
import StagePassModal from '@/components/StagePassModal.vue';
import AlertsModal from '@/components/AlertsModal.vue';
import ChecksModal from '@/components/ChecksModal.vue';
import LegalModal from '@/components/LegalModal.vue';
import DeleteAccountModal from '@/components/DeleteAccountModal.vue';
import VerifyEmailBanner from '@/components/VerifyEmailBanner.vue';
import CookieBanner from '@/components/CookieBanner.vue';
import { consent, reopenConsent } from '@/analytics';
import { legal, openLegal, loadSite } from '@/legal';
import { auth } from '@/auth';
import { pass, requirePass, handleReturn } from '@/pass';

// Begintoestand uit de URL halen, zodat gedeelde links meteen goed openen.
// Het bedrijf of de vacature uit het pad openen we pas als de bedrijven geladen zijn (applyUrl).
const initial = readUrl();

const companies = ref([]);
const loadError = ref(false);
const query = ref(initial.query);
const filters = ref(initial.filters);
const selectedSlug = ref(null);
const selectedVacancyId = ref(null);
// Geopend via /stages/...: dat pad houden zolang de filters nog precies die van de link zijn
const landing = ref(null); // { path, state }

const showFilters = ref(false);
// Link uit de "wachtwoord vergeten"-mail: /?wachtwoord-herstellen=<code>&email=<adres>
const resetParams = new URLSearchParams(window.location.search);
const passwordReset = ref(resetParams.get('wachtwoord-herstellen')
  ? { token: resetParams.get('wachtwoord-herstellen'), email: resetParams.get('email') ?? '' }
  : null);

const showAuth = ref(Boolean(passwordReset.value));

function closeAuth() {
  showAuth.value = false;
  passwordReset.value = null;
}
const showMyInternships = ref(false);
const showPostVacancy = ref(false);

// Overzicht van je brief- en CV-checks; een check aanklikken opent die vacature op de kaart
const showChecks = ref(false);
const showDeleteAccount = ref(false);
function openCheckVacancy(vacancyId) {
  const company = companies.value.find(item => item.vacancies.some(vacancy => vacancy.id === vacancyId));
  showChecks.value = false;
  if (company) selectCompany(company.slug, vacancyId);
}

// Stage-alerts (Stagepas). suggest = vanuit "Filteren": de huidige filters voorstellen
const showAlerts = ref(false);
const alertsSuggest = ref(false);
function openAlerts(suggest) {
  if (!auth.user) {
    showAuth.value = true;
    return;
  }
  if (!requirePass('alerts')) return;
  alertsSuggest.value = suggest;
  showFilters.value = false;
  showAlerts.value = true;
}

function loginToPost() {
  showPostVacancy.value = false;
  showAuth.value = true;
}

const selectedCompany = computed(() =>
  companies.value.find(company => company.slug === selectedSlug.value) ?? null
);

// Vestigingen waar een vacature plaatsvindt. Geen vestiging gekoppeld = alle vestigingen.
function locationsOf(company, vacancy) {
  const linked = company.addresses.filter(address => vacancy.address_ids.includes(address.id));
  return linked.length ? linked : company.addresses;
}

// Zoekt in bedrijfsnaam, beschrijving en plaatsen, én in de vacature zelf
// (zonder vacature: alleen in het bedrijf, voor "Alle bedrijven")
function matchesSearch(company, vacancy = null) {
  const search = query.value.trim().toLowerCase();
  if (!search) return true;

  const text = [
    company.name,
    company.description,
    ...(vacancy ? locationsOf(company, vacancy) : company.addresses).map(address => address.city),
    vacancy?.title,
    vacancy?.description,
    ...(vacancy?.tags ?? []).map(tag => tag.name),
  ].join(' ').toLowerCase();

  return text.includes(search);
}

// Binnen een groep is één match genoeg (Vue óf React),
// tussen groepen moet alles kloppen (Vue/React én MBO 4).
function matchesFilters(company, vacancy) {
  const f = filters.value;
  const anyOf = (selected, values) => selected.length === 0 || selected.some(value => values.includes(value));

  return anyOf(f.tags, vacancy.tags.map(tag => tag.slug))
    && anyOf(f.types, [vacancy.type])
    && anyOf(f.levels, vacancy.levels.map(level => level.slug))
    && anyOf(f.periods, vacancy.start_periods)
    && anyOf(f.workModes, [vacancy.work_mode])
    && matchesCompany(company)
    && (vacancy.allowance ?? 0) >= f.minAllowance
    && matchesVerification(vacancy, f.verification)
    && reachableLocations(company, vacancy).length > 0;
}

// Soort bedrijf en erkend leerbedrijf (geldt ook voor "Alle bedrijven")
function matchesCompany(company) {
  const f = filters.value;
  return (f.companyTypes.length === 0 || f.companyTypes.includes(company.company_type))
    && (!f.recognizedOnly || company.recognized_training_company);
}

// Maximale reistijd telt alleen als de student een vertrekpunt heeft ingesteld
const travelLimitActive = computed(() => Boolean(filters.value.maxTravel && travel.origin));

// Vestigingen van een vacature die binnen de maximale reistijd liggen
function reachableLocations(company, vacancy = null) {
  const locations = vacancy ? locationsOf(company, vacancy) : company.addresses;
  if (!travelLimitActive.value) return locations;
  return locations.filter(address => (travel.minutes[address.id] ?? Infinity) <= filters.value.maxTravel);
}

// 'silver' = minstens zilver (dus goud telt ook), 'gold' = alleen goud
function matchesVerification(vacancy, wanted) {
  if (wanted === 'gold') return vacancy.verification_level === 'gold';
  if (wanted === 'silver') return vacancy.is_verified;
  return true;
}

// Id's van alle vacatures die passen bij zoekterm en filters
const matchingVacancyIds = computed(() => {
  const ids = new Set();
  for (const company of companies.value) {
    for (const vacancy of company.vacancies) {
      if (matchesSearch(company, vacancy) && matchesFilters(company, vacancy)) ids.add(vacancy.id);
    }
  }
  return ids;
});

// Bedrijven met minstens één passende vacature, met hoeveel en waar.
// Met "Alle bedrijven" ook de rest, als ze passen bij
// de zoekterm en de reistijd. Met een vertrekpunt: dichtstbijzijnde eerst.
const results = computed(() => {
  const list = companies.value
    .map(company => {
      const vacancies = company.vacancies.filter(vacancy => matchingVacancyIds.value.has(vacancy.id));
      if (!vacancies.length) {
        const addresses = filters.value.allCompanies && matchesSearch(company) && matchesCompany(company) ? reachableLocations(company) : [];
        return { company, vacancies, addresses, open: true };
      }
      const addressIds = new Set(vacancies.flatMap(vacancy => reachableLocations(company, vacancy).map(address => address.id)));
      return { company, vacancies, addresses: company.addresses.filter(address => addressIds.has(address.id)), open: false };
    })
    .filter(result => result.addresses.length);

  if (travel.origin) {
    list.sort((a, b) => (fastestTo(a.addresses) ?? Infinity) - (fastestTo(b.addresses) ?? Infinity));
  }
  return list;
});

// Eén stip per vestiging waar minstens één passende vacature is
// (open = geen passende vacature, alleen bij "Alle bedrijven": grijze stip)
const points = computed(() =>
  results.value.flatMap(({ company, addresses, open }) =>
    addresses.map(address => ({
      id: address.id,
      slug: company.slug,
      name: company.name,
      coordinates: address.coordinates,
      open,
    }))
  )
);

// Waar de kaart naartoe moet bij het openen: de vestigingen van de geopende vacature,
// of anders alle vestigingen van het bedrijf
const focusCoordinates = computed(() => {
  const company = selectedCompany.value;
  if (!company) return [];
  const vacancy = company.vacancies.find(vacancy => vacancy.id === selectedVacancyId.value);
  const addresses = vacancy ? locationsOf(company, vacancy) : company.addresses;
  return addresses.map(address => address.coordinates);
});

const activeFilterCount = computed(() => {
  const f = filters.value;
  return f.tags.length + f.types.length + f.levels.length + f.periods.length + f.workModes.length
    + f.companyTypes.length + (f.recognizedOnly ? 1 : 0) + (f.minAllowance > 0 ? 1 : 0) + (f.verification ? 1 : 0) + (travelLimitActive.value ? 1 : 0)
    + (f.allCompanies ? 1 : 0);
});

function selectCompany(slug, vacancyId = null) {
  selectedSlug.value = slug;
  selectedVacancyId.value = vacancyId;
  // Op mobiel past "Mijn stages" niet naast de sidebar
  if (window.matchMedia('(max-width: 700px)').matches) showMyInternships.value = false;
}

function closeSidebar() {
  selectedSlug.value = null;
  selectedVacancyId.value = null;
}

const selectedVacancy = computed(() =>
  selectedCompany.value?.vacancies.find(vacancy => vacancy.id === selectedVacancyId.value) ?? null
);

const onLanding = computed(() =>
  Boolean(landing.value) && landing.value.state === JSON.stringify({ query: query.value, filters: filters.value })
);

// Pad in de adresbalk: /vacatures/..., /bedrijven/..., /stages/... of /
const pagePath = computed(() => {
  if (selectedCompany.value) return pathOf(selectedVacancy.value ?? selectedCompany.value);
  return onLanding.value ? landing.value.path : '/';
});

// URL bijwerken. Een ander bedrijf of andere vacature openen is een nieuwe stap in
// de geschiedenis, zodat de terug-knop van de browser werkt zoals je verwacht.
// Tijdens het inlezen van een URL (restoring) alleen vervangen.
let restoring = false;
function urlState() {
  // Op /stages/... zitten de filters al in het pad
  if (pagePath.value === landing.value?.path) return { path: pagePath.value, query: '', filters: emptyFilters() };
  return { path: pagePath.value, query: query.value, filters: filters.value };
}
watch([query, filters], () => writeUrl(urlState()), { deep: true });
watch([selectedSlug, selectedVacancyId], () => writeUrl(urlState(), { push: !restoring }));

// Paginatitel en canonieke link volgen wat er open is (SEO)
watch(pagePath, path => {
  const meta = selectedCompany.value ? metaFor(selectedCompany.value, selectedVacancy.value)
    : onLanding.value ? LOADED_META : SITE_META;
  setPageMeta({ ...meta, canonical: window.location.origin + path });
});

// Een URL (bij openen of via de terug-knop) toepassen op de kaart
async function applyUrl(state) {
  let { selectedSlug: slug, selectedVacancyId: vacancyId, query: search, filters: chosen } = state;

  // /vacatures/16-...: het bedrijf erbij zoeken. Bestaat de vacature niet (meer), dan gewoon de kaart.
  if (vacancyId && !slug) {
    slug = companies.value.find(company => company.vacancies.some(vacancy => vacancy.id === vacancyId))?.slug ?? null;
  }
  if (!slug) vacancyId = null;

  landing.value = null;
  const resolved = state.landingSegments && resolveLanding(state.landingSegments, companies.value);
  if (resolved) {
    search = resolved.query;
    chosen = resolved.filters;
    landing.value = { path: window.location.pathname, state: JSON.stringify(resolved) };
  }

  restoring = true;
  selectedSlug.value = slug;
  selectedVacancyId.value = vacancyId;
  query.value = search;
  filters.value = chosen;
  await nextTick();
  restoring = false;
  writeUrl(urlState()); // bijv. oude ?bedrijf=... links omzetten naar /bedrijven/...
}

function onPopState() {
  applyUrl(readUrl());
}

onMounted(async () => {
  window.addEventListener('popstate', onPopState);
  // De herstelcode uit de adresbalk halen (hij staat nu veilig in het geheugen)
  if (passwordReset.value) writeUrl(urlState());
  // Daarna: terug van het betalen van de Stagepas?
  restoreSession().then(handleReturn);
  loadSite();

  try {
    const { data } = await api('/companies');
    companies.value = data;
    await applyUrl(initial);
  } catch (error) {
    console.error(error);
    loadError.value = true;
  }
});

onUnmounted(() => {
  window.removeEventListener('popstate', onPopState);
});
</script>

<template>
  <div class="app">
    <Sidebar
      :company="selectedCompany"
      :matching-vacancy-ids="matchingVacancyIds"
      :open-vacancy-id="selectedVacancyId"
      @open-vacancy="id => selectedVacancyId = id"
      @close="closeSidebar"
      @login-required="showAuth = true"
    />

    <main class="map-area">
      <div class="controls">
        <SearchBar
          v-model="query"
          :results="results"
          :all-companies="filters.allCompanies"
          :active-filter-count="activeFilterCount"
          :filters-open="showFilters"
          @select="selectCompany"
          @toggle-filters="showFilters = !showFilters"
        />
        <FilterPanel
          v-if="showFilters"
          v-model="filters"
          :companies="companies"
          :result-count="matchingVacancyIds.size"
          :company-count="results.length"
          @close="showFilters = false"
          @save-alert="openAlerts(true)"
        />
        <TravelPanel v-else @login-required="showAuth = true" />
      </div>

      <UserMenu
        class="user-menu"
        @login="showAuth = true"
        @open-my-internships="showMyInternships = !showMyInternships"
        @post-vacancy="showPostVacancy = true"
        @open-alerts="openAlerts(false)"
        @open-checks="showChecks = true"
        @delete-account="showDeleteAccount = true"
      />

      <p v-if="pass.notice" class="notice" role="status">{{ pass.notice }}</p>
      <VerifyEmailBanner v-else-if="auth.user && !auth.user.email_verified && !auth.user.is_admin" class="verify-banner" />

      <!-- Verplichte informatie, als venster (geen losse pagina's) -->
      <nav class="legal-links" aria-label="Informatie">
        <button @click="openLegal('terms')">Voorwaarden</button>
        <button @click="openLegal('privacy')">Privacy</button>
        <button @click="openLegal('contact')">Contact</button>
        <button v-if="consent.enabled" @click="reopenConsent">Cookies</button>
      </nav>

      <CookieBanner />

      <p v-if="loadError" class="load-error">
        Vacatures konden niet geladen worden. Draait de API? Probeer daarna de pagina te verversen.
      </p>

      <Map
        :points="points"
        :selected-slug="selectedSlug"
        :focus-coordinates="focusCoordinates"
        :origin="travel.origin?.coordinates ?? null"
        :area="travel.showArea ? travel.area : null"
        @select="selectCompany"
      />

      <CompanyBanner />

      <MyInternships
        v-if="showMyInternships"
        @select="selectCompany"
        @close="showMyInternships = false"
      />
    </main>

    <AuthModal
      v-if="showAuth"
      :reset-token="passwordReset?.token"
      :reset-email="passwordReset?.email"
      @close="closeAuth"
    />
    <StagePassModal v-if="pass.modalOpen" @login-required="showAuth = true" />
    <LegalModal v-if="legal.open" />
    <DeleteAccountModal v-if="showDeleteAccount" @close="showDeleteAccount = false" />
    <ChecksModal v-if="showChecks" @close="showChecks = false" @open-vacancy="openCheckVacancy" />
    <AlertsModal
      v-if="showAlerts"
      :query="query"
      :filters="filters"
      :suggest="alertsSuggest"
      @close="showAlerts = false"
    />
    <PostVacancyModal
      v-if="showPostVacancy"
      :companies="companies"
      @close="showPostVacancy = false"
      @login-required="loginToPost"
    />
  </div>
</template>

<style scoped>
.app {
  display: flex;
  height: 100vh;
  height: 100dvh;
  overflow: hidden;
}

.map-area {
  position: relative;
  flex: 1;
  min-width: 0;
}

.notice {
  position: absolute;
  top: 76px;
  left: 50%;
  z-index: 20;
  margin: 0;
  padding: 10px 16px;
  border-radius: 10px;
  background: var(--surface);
  box-shadow: var(--shadow);
  color: var(--text);
  font-size: 14px;
  transform: translateX(-50%);
}

.verify-banner {
  position: absolute;
  top: 76px;
  left: 50%;
  z-index: 20;
  width: max-content;
  max-width: min(520px, calc(100% - 32px));
  transform: translateX(-50%);
}

/* Klein, rechtsonder naast de bronvermelding van de kaart */
.legal-links {
  position: absolute;
  right: 64px;
  bottom: 22px;
  z-index: 5;
  display: flex;
  gap: 2px;
  padding: 2px 6px;
  border-radius: 6px;
  background: rgba(17, 17, 17, 0.75);
}

.legal-links button {
  padding: 2px 6px;
  border: none;
  background: none;
  color: #d4d4d8;
  font: inherit;
  font-size: 11px;
  cursor: pointer;
}

.legal-links button:hover {
  color: var(--accent);
}

/* Mobiel: linksonder, boven het logo van de kaart */
@media (max-width: 700px) {
  .legal-links {
    right: auto;
    bottom: 40px;
    left: 8px;
  }
}

.controls {
  position: absolute;
  top: 16px;
  left: 16px;
  z-index: 10;
  display: flex;
  flex-direction: column;
  gap: 8px;
  width: min(380px, calc(100% - 96px));
  max-height: calc(100% - 32px);
}

/* Mobiel: rechtsboven staan twee ronde knoppen (plaatsen + account), dus de zoekbalk wordt smaller */
@media (max-width: 700px) {
  .controls {
    width: calc(100% - 152px);
  }
}

.user-menu {
  position: absolute;
  top: 16px;
  right: 16px;
  z-index: 10;
}

.load-error {
  position: absolute;
  bottom: 24px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 10;
  width: max-content;
  max-width: calc(100% - 32px);
  margin: 0;
  padding: 10px 16px;
  border-radius: 8px;
  background: var(--danger);
  color: var(--text);
  font-size: 14px;
}
</style>
