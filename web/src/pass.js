import { reactive, computed } from 'vue';
import { api } from '@/api';
import { auth } from '@/auth';
import { legal } from '@/legal';

// De Stagepas: eenmalig kopen via Mollie. Functies die erbij horen roepen requirePass() aan;
// zonder pas opent dan het koopscherm (StagePassModal).
export const PRICE = '€ 10';

export const pass = reactive({
  modalOpen: false,
  reason: '', // welke functie de student probeerde, bijv. 'reviews' (voor de tekst in het koopscherm)
  state: 'offer', // offer, success, failed
  busy: false,
  error: '',
  notice: '', // korte melding bovenaan de kaart
  consent: false, // vinkje: directe levering, afstand van herroepingsrecht (ConsentCheckbox)
});

export const hasPass = computed(() => Boolean(auth.user?.has_pass));

// STAGEPAS_ENABLED in api/.env. Uit = niets te koop: de pasfuncties zijn gratis na inloggen
// (de API geeft dan iedereen has_pass), de brief- en CV-check is verborgen.
export const passEnabled = computed(() => legal.site?.stagepas_enabled !== false);

// true = de student mag verder; false = het koopscherm is geopend
export function requirePass(reason) {
  if (hasPass.value) return true;
  openPass(reason);
  return false;
}

export function openPass(reason = '') {
  pass.reason = reason;
  pass.state = 'offer';
  pass.error = '';
  pass.modalOpen = true;
}

export async function buyPass() {
  pass.busy = true;
  pass.error = '';
  try {
    const { data } = await api('/pass/checkout', { method: 'POST', body: { waive_withdrawal: pass.consent } });
    if (data.checkout_url) {
      window.location.href = data.checkout_url; // naar Mollie; daarna komt de student terug op /?stagepas=terug
      return;
    }
    // Lokaal zonder Mollie-sleutel: meteen klaar
    auth.user = { ...auth.user, has_pass: true };
    pass.state = 'success';
  } catch (error) {
    pass.error = error.message || 'Betalen lukt nu niet. Probeer het later opnieuw.';
  } finally {
    pass.busy = false;
  }
}

// Extra checks bijkopen. true = lokaal (demo) meteen toegevoegd; anders gaat de student naar Mollie.
export async function buyChecks() {
  pass.busy = true;
  pass.error = '';
  try {
    const { data } = await api('/pass/checkout', { method: 'POST', body: { product: 'checks', waive_withdrawal: pass.consent } });
    if (data.checkout_url) {
      window.location.href = data.checkout_url;
      return false;
    }
    showNotice('Je extra checks zijn toegevoegd.');
    return true;
  } catch (error) {
    pass.error = error.message || 'Betalen lukt nu niet. Probeer het later opnieuw.';
    return false;
  } finally {
    pass.busy = false;
  }
}

// Terug van Mollie (/?stagepas=terug): de betaling nakijken. Mollie meldt het live ook zelf (webhook),
// maar zo weet de student het meteen. Soms duurt "betaald" een paar seconden, dus een paar keer proberen.
const returnedFromPayment = new URLSearchParams(window.location.search).get('stagepas') === 'terug';
const unsubscribed = new URLSearchParams(window.location.search).get('alert') === 'afgemeld';
const emailVerified = new URLSearchParams(window.location.search).get('email') === 'bevestigd';

export async function handleReturn() {
  if (unsubscribed) showNotice('Je bent afgemeld voor deze stage-alert.');
  if (emailVerified) {
    showNotice('Je e-mailadres is bevestigd. Welkom!');
    if (auth.user) auth.user = { ...auth.user, email_verified: true };
  }
  if (!returnedFromPayment || !auth.user) return;

  let data = {};
  for (let attempt = 0; attempt < 4; attempt++) {
    ({ data } = await api('/pass/sync', { method: 'POST' }).catch(() => ({ data: {} })));
    // Extra checks gekocht: alleen een melding
    if (data.product === 'checks' && data.status === 'paid') {
      showNotice('Je extra checks zijn toegevoegd.');
      return;
    }
    if (data.product !== 'checks' && data.has_pass) {
      auth.user = { ...auth.user, has_pass: true };
      pass.state = 'success';
      pass.modalOpen = true;
      return;
    }
    if (['failed', 'canceled', 'expired'].includes(data.status)) break;
    await new Promise(resolve => setTimeout(resolve, 1500));
  }
  if (data.product === 'checks') {
    showNotice('De betaling voor je extra checks is niet gelukt. Er is niets afgeschreven.');
    return;
  }
  pass.state = 'failed';
  pass.modalOpen = true;
}

export function showNotice(text) {
  pass.notice = text;
  setTimeout(() => {
    if (pass.notice === text) pass.notice = '';
  }, 5000);
}
