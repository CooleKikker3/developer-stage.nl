// Zoekterm, filters, het gekozen bedrijf en de geopende vacature in de URL bewaren,
// zodat je een link kunt delen. De kaart is de enige pagina; het pad zegt wat er open staat:
//   /bedrijven/sitix-software-group          bedrijf open in de zijbalk
//   /vacatures/16-junior-webdeveloper        vacature open
//   /stages/utrecht/laravel                  kaart met die filters (zie resolveLanding)
//   /?tech=vue,laravel&soort=graduation      kaart met eigen filters
// Laravel serveert dezelfde paden met de gegevens erin voor zoekmachines.

export function emptyFilters() {
  return {
    tags: [],
    types: [], // 'graduation' (afstudeerstage), 'work_placement' (meewerkstage)
    levels: [],
    periods: [],
    workModes: [],
    companyTypes: [], // 'software_company', 'it_department'
    recognizedOnly: false, // true = alleen erkende leerbedrijven (SBB)
    minAllowance: 0, // in euro per maand, 0 = geen minimum
    verification: '', // '' = alles, 'silver' = goud of zilver, 'gold' = alleen goud
    maxTravel: 0, // maximale reistijd in minuten, 0 = geen maximum (werkt alleen met een vertrekpunt)
    allCompanies: false, // true = ook bedrijven zonder (passende) vacature
  };
}

const list = value => (value ? value.split(',').filter(Boolean) : []);

export function readUrl() {
  const params = new URLSearchParams(window.location.search);
  const path = window.location.pathname;
  const company = path.match(/^\/bedrijven\/([a-z0-9-]+)\/?$/);
  const vacancy = path.match(/^\/vacatures\/(\d+)/);
  const landing = path.match(/^\/stages((?:\/[a-z0-9-]+){1,2})\/?$/);

  return {
    // Oude links (?bedrijf=...&vacature=...) blijven werken
    selectedSlug: company?.[1] ?? params.get('bedrijf'),
    selectedVacancyId: parseInt(vacancy?.[1] ?? params.get('vacature'), 10) || null,
    landingSegments: landing ? landing[1].slice(1).split('/') : null,
    query: params.get('q') ?? '',
    filters: {
      tags: list(params.get('tech')),
      types: list(params.get('soort')),
      levels: list(params.get('niveau')),
      periods: list(params.get('start')),
      workModes: list(params.get('werkvorm')),
      companyTypes: list(params.get('bedrijfstype')),
      recognizedOnly: params.get('erkend') === '1',
      minAllowance: Math.max(0, parseInt(params.get('vergoeding'), 10) || 0),
      verification: { goud: 'gold', zilver: 'silver' }[params.get('gecontroleerd')] ?? '',
      maxTravel: Math.max(0, parseInt(params.get('reistijd'), 10) || 0),
      allCompanies: params.get('bedrijven') === 'alle',
    },
  };
}

// "'s-Hertogenbosch" => "s-hertogenbosch", zoals Str::slug in Laravel
export function slugify(text) {
  return text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
    .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
}

const TYPE_SLUGS = { afstudeerstage: 'graduation', meewerkstage: 'work_placement' };

// /stages/utrecht/laravel => zoekterm "Utrecht" + filter Laravel. Elk deel is een plaats,
// techniek, opleidingsniveau of soort stage. Onbekend deel: null (dan gewoon de kaart).
export function resolveLanding(segments, companies) {
  const state = { query: '', filters: emptyFilters() };
  const cities = {};
  const tags = new Set();
  const levels = new Set();
  for (const company of companies) {
    for (const address of company.addresses) cities[slugify(address.city)] = address.city;
    for (const vacancy of company.vacancies) {
      vacancy.tags.forEach(tag => tags.add(tag.slug));
      vacancy.levels.forEach(level => levels.add(level.slug));
    }
  }

  for (const segment of segments) {
    if (TYPE_SLUGS[segment]) state.filters.types = [TYPE_SLUGS[segment]];
    else if (levels.has(segment)) state.filters.levels = [segment];
    else if (tags.has(segment)) state.filters.tags = [segment];
    else if (cities[segment]) state.query = cities[segment];
    else return null;
  }
  return state;
}

export function buildUrl({ path, query, filters }) {
  const params = new URLSearchParams();
  if (query.trim()) params.set('q', query.trim());
  if (filters.tags.length) params.set('tech', filters.tags.join(','));
  if (filters.types.length) params.set('soort', filters.types.join(','));
  if (filters.levels.length) params.set('niveau', filters.levels.join(','));
  if (filters.periods.length) params.set('start', filters.periods.join(','));
  if (filters.workModes.length) params.set('werkvorm', filters.workModes.join(','));
  if (filters.companyTypes.length) params.set('bedrijfstype', filters.companyTypes.join(','));
  if (filters.recognizedOnly) params.set('erkend', '1');
  if (filters.minAllowance > 0) params.set('vergoeding', filters.minAllowance);
  if (filters.verification) params.set('gecontroleerd', { gold: 'goud', silver: 'zilver' }[filters.verification]);
  if (filters.maxTravel > 0) params.set('reistijd', filters.maxTravel);
  if (filters.allCompanies) params.set('bedrijven', 'alle');

  const search = params.toString().replaceAll('%2C', ',');
  return path + (search ? '?' + search : '');
}

// push = nieuwe stap in de geschiedenis (terug-knop werkt), anders vervangen
export function writeUrl(state, { push = false } = {}) {
  const url = buildUrl(state);
  if (url === window.location.pathname + window.location.search) return;
  if (push) history.pushState(null, '', url);
  else history.replaceState(null, '', url);
}

// Pad van een bedrijf of vacature, bijv. "/bedrijven/pixel" (page_url komt uit de API)
export function pathOf(item) {
  return new URL(item.page_url, window.location.origin).pathname;
}

// Link naar één bedrijf of vacature, zonder je eigen zoekterm en filters
export function shareUrl(item) {
  return window.location.origin + pathOf(item);
}
