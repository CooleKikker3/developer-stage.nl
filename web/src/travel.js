import { reactive, watch } from 'vue';
import { api, ApiError } from '@/api';
import { auth } from '@/auth';

// Reistijd vanaf het vertrekpunt van de student naar alle vestigingen.
// Het vertrekpunt blijft in deze browser (localStorage) en wordt nergens opgeslagen.
const STORAGE_KEY = 'developer-stage-travel';

export const travel = reactive({
  origin: null, // { label: '3511 AA Utrecht', coordinates: [lengtegraad, breedtegraad] }
  mode: 'transit', // transit, bicycle, car
  minutes: {}, // vestiging-id => minuten (null = geen route)
  estimated: false, // true = schatting op basis van afstand
  loading: false,
  error: '',
  // Reistijd-kaart (Stagepas): gekleurde gebieden rond het vertrekpunt
  showArea: false,
  area: null, // GeoJSON met per gebied properties.minutes (15, 30, 45)
  areaEstimated: false,
});

try {
  const saved = JSON.parse(localStorage.getItem(STORAGE_KEY));
  if (saved?.origin) travel.origin = saved.origin;
  if (saved?.mode) travel.mode = saved.mode;
} catch {
  // localStorage niet beschikbaar: dan begint de student gewoon zonder vertrekpunt
}

function save() {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ origin: travel.origin, mode: travel.mode }));
  } catch {
    // niet erg
  }
}

export async function setOriginFromAddress(query) {
  travel.error = '';
  try {
    const { data } = await api(`/geocode?q=${encodeURIComponent(query)}`);
    travel.origin = { label: data.label, coordinates: [data.longitude, data.latitude] };
  } catch (error) {
    travel.error = error instanceof ApiError && error.status === 404
      ? 'Dit adres hebben we niet kunnen vinden.'
      : 'Adres zoeken lukt nu niet. Probeer het later opnieuw.';
  }
}

export function setOriginFromDevice() {
  travel.error = '';
  if (!navigator.geolocation) {
    travel.error = 'Je browser kan je locatie niet bepalen.';
    return;
  }
  navigator.geolocation.getCurrentPosition(
    position => {
      travel.origin = {
        label: 'Mijn huidige locatie',
        coordinates: [position.coords.longitude, position.coords.latitude],
      };
    },
    () => {
      travel.error = 'Je locatie kon niet worden bepaald. Vul een adres of postcode in.';
    },
  );
}

export function clearOrigin() {
  travel.origin = null;
  travel.minutes = {};
}

async function loadTimes() {
  if (!travel.origin) return;
  travel.loading = true;
  travel.error = '';
  const [longitude, latitude] = travel.origin.coordinates;
  try {
    const data = await api(`/travel-times?mode=${travel.mode}&latitude=${latitude}&longitude=${longitude}`);
    travel.minutes = data.minutes;
    travel.estimated = data.estimated;
  } catch {
    travel.minutes = {};
    travel.error = 'Reistijden konden niet worden berekend.';
  } finally {
    travel.loading = false;
  }
}

// Nieuw vertrekpunt of ander vervoer: opslaan en opnieuw berekenen
watch(() => [travel.origin, travel.mode], () => {
  save();
  loadTimes();
}, { immediate: true });

async function loadArea() {
  travel.area = null;
  if (!travel.showArea || !travel.origin || !auth.user?.has_pass) return;
  const [longitude, latitude] = travel.origin.coordinates;
  try {
    const data = await api(`/travel-area?mode=${travel.mode}&latitude=${latitude}&longitude=${longitude}`);
    travel.area = data.area;
    travel.areaEstimated = data.estimated;
  } catch {
    travel.error = 'De reistijd-kaart kon niet worden geladen.';
  }
}

watch(() => [travel.showArea, travel.origin, travel.mode, auth.user?.has_pass], loadArea);

// Kortste reistijd naar een van deze vestigingen (of null)
export function fastestTo(addresses) {
  const times = addresses.map(address => travel.minutes[address.id]).filter(minutes => minutes != null);
  return times.length ? Math.min(...times) : null;
}

// 18 → "18 min", 85 → "1 u 25 min", 300 → "5+ uur"; schatting krijgt een ±
export function formatMinutes(minutes) {
  if (minutes == null) return 'geen route';
  const prefix = travel.estimated ? '± ' : '';
  if (minutes < 60) return `${prefix}${minutes} min`;
  if (minutes >= 180) return `${Math.floor(minutes / 60)}+ uur`;
  const rest = minutes % 60;
  return `${prefix}${Math.floor(minutes / 60)} u${rest ? ` ${rest} min` : ''}`;
}
