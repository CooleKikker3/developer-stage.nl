// Meten op de site.
// 1. Eigen tellers per vacature (bekeken / doorgeklikt): anoniem, zonder cookies, altijd aan.
// 2. Google Analytics: alleen als VITE_GA_ID is ingesteld én de bezoeker toestemming geeft (cookiemelding).
import { reactive } from 'vue';
import { api } from '@/api';

const GA_ID = import.meta.env.VITE_GA_ID;
const CONSENT_KEY = 'cookie-consent'; // 'yes' of 'no'

export const consent = reactive({
  enabled: Boolean(GA_ID),
  choice: readChoice(), // null = nog niet gekozen
});

function readChoice() {
  try {
    return localStorage.getItem(CONSENT_KEY);
  } catch {
    return null;
  }
}

export function setConsent(accepted) {
  consent.choice = accepted ? 'yes' : 'no';
  try {
    localStorage.setItem(CONSENT_KEY, consent.choice);
  } catch {
    // Privémodus: dan vragen we het volgende bezoek opnieuw
  }
  if (accepted) loadGoogleAnalytics();
}

// Cookiemelding opnieuw tonen (link "Cookies" onderaan)
export function reopenConsent() {
  consent.choice = null;
}

let loaded = false;
function loadGoogleAnalytics() {
  if (loaded || !GA_ID) return;
  loaded = true;
  window.dataLayer = window.dataLayer || [];
  window.gtag = function gtag() {
    window.dataLayer.push(arguments);
  };
  window.gtag('js', new Date());
  // Paginawissels in de kaart (andere URL zonder herladen) meet GA zelf via "enhanced measurement"
  window.gtag('config', GA_ID);
  const script = document.createElement('script');
  script.async = true;
  script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(GA_ID)}`;
  document.head.append(script);
}

if (consent.choice === 'yes') loadGoogleAnalytics();

// Eén keer per bezoek per vacature tellen, zodat heen-en-weer klikken niet blijft optellen
export function trackVacancy(vacancy, type) {
  const key = `stat:${type}:${vacancy.id}`;
  try {
    if (sessionStorage.getItem(key)) return;
    sessionStorage.setItem(key, '1');
  } catch {
    // Geen sessionStorage: dan gewoon tellen
  }

  api(`/vacancies/${vacancy.id}/stats`, { method: 'POST', body: { type } }).catch(() => {});
  window.gtag?.('event', type === 'view' ? 'vacancy_view' : 'vacancy_apply_click', {
    vacancy_id: vacancy.id,
    vacancy_title: vacancy.title,
  });
}
