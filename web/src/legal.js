import { reactive } from 'vue';
import { api } from '@/api';

// Vensters Voorwaarden, Privacy en Contact (geen losse pagina's: alles blijft op de kaart).
// De bedrijfsgegevens (naam, KvK, adres, e-mail) komen uit api/.env via /api/site.
export const legal = reactive({
  open: false,
  tab: 'terms', // terms, privacy, contact
  site: null,
});

export async function openLegal(tab = 'terms') {
  legal.tab = tab;
  legal.open = true;
  if (!legal.site) {
    try {
      legal.site = (await api('/site')).data;
    } catch {
      legal.site = {};
    }
  }
}
