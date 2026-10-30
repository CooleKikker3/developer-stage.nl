// Titel, beschrijving en canonieke link van de pagina bijwerken als je een bedrijf of vacature opent,
// zodat ze kloppen met het pad in de adresbalk (/bedrijven/..., /vacatures/..., /stages/...).
// Laravel zet dezelfde gegevens al in de HTML voor zoekmachines; dit houdt ze gelijk tijdens het klikken.

const SUFFIX = ' | developer-stage.nl';

// Gewone kaart, zonder iets open
export const SITE_META = {
  title: `Stage software development zoeken op de kaart${SUFFIX}`,
  description: 'Vind je stage als developer: alle stagevacatures voor studenten Software Development (MBO, HBO en WO) op één interactieve kaart. Met de hand gecontroleerd, met reistijd en direct solliciteren.',
};

// Wat de server bij het openen meegaf (bijv. de titel van /stages/utrecht/laravel)
export const LOADED_META = {
  title: document.title,
  description: document.querySelector('meta[name="description"]')?.content ?? SITE_META.description,
};

// De canonieke link staat niet in index.html (Vite zou "/" als bestand willen inlezen), dus zo nodig aanmaken
if (!document.querySelector('link[rel="canonical"]')) {
  const link = document.createElement('link');
  link.rel = 'canonical';
  link.href = `${window.location.origin}/`;
  document.head.appendChild(link);
}

function setMeta(selector, attribute, value) {
  const element = document.querySelector(selector);
  if (element) element.setAttribute(attribute, value);
}

export function setPageMeta({ title, description, canonical }) {
  document.title = title;
  setMeta('meta[name="description"]', 'content', description);
  setMeta('link[rel="canonical"]', 'href', canonical);
  setMeta('meta[property="og:title"]', 'content', title.replace(SUFFIX, ''));
  setMeta('meta[property="og:description"]', 'content', description);
  setMeta('meta[property="og:url"]', 'content', canonical);
}

// Bij een open bedrijf (en eventueel een open vacature) de juiste gegevens kiezen
export function metaFor(company, vacancy) {
  if (vacancy) {
    return {
      title: `${vacancy.title} bij ${company.name}${SUFFIX}`,
      description: `${vacancy.title} bij ${company.name}. Bekijk de stage op de kaart, met reistijd en keurmerk.`,
    };
  }
  return {
    title: `Stage bij ${company.name}${SUFFIX}`,
    description: company.description || `Stagevacatures bij ${company.name} op developer-stage.nl.`,
  };
}
