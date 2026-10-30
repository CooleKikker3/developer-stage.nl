<template>
  <div class="map" ref="mapContainer"></div>
</template>

<script setup>
import { Map, LngLatBounds, Marker, config } from '@maptiler/sdk';
import { shallowRef, onMounted, onUnmounted, watch } from 'vue';
import '@maptiler/sdk/dist/maptiler-sdk.css';

const props = defineProps({
  // Eén punt per vestiging: { id, slug, name, coordinates }
  points: { type: Array, required: true },
  // Reistijd-kaart: GeoJSON met gebieden (properties.minutes), of null
  area: { type: Object, default: null },
  selectedSlug: { type: String, default: null },
  // Waar de kaart naartoe moet als je een bedrijf of vacature opent
  focusCoordinates: { type: Array, default: () => [] },
  // Vertrekpunt van de student voor reistijden: [lengtegraad, breedtegraad]
  origin: { type: Array, default: null },
});
const emit = defineEmits(['select']);

// Zelfde kleur als --accent in main.css (MapLibre kan geen CSS-variabelen lezen)
const COLOR_SELECTED = '#c8f169'; // accentkleur (limoen), zie --accent in main.css
const COLOR_OPEN = '#9ca3af';

const mapContainer = shallowRef(null);
let map = null;
const EMPTY = { type: 'FeatureCollection', features: [] };
let mapLoaded = false;
let skipNextFocus = false;

// Alleen platte waarden in de properties: MapLibre zet geneste objecten
// om naar JSON-strings. De volledige gegevens zoekt App.vue op via de slug.
function toGeoJSON(points) {
  return {
    type: 'FeatureCollection',
    features: points.map(point => ({
      type: 'Feature',
      properties: { slug: point.slug, name: point.name, open: Boolean(point.open) },
      geometry: { type: 'Point', coordinates: point.coordinates },
    })),
  };
}

// Alle vestigingen van het geselecteerde bedrijf worden blauw
function selectedFilter() {
  return ['==', ['get', 'slug'], props.selectedSlug ?? ''];
}

// Eén vestiging: ernaartoe vliegen. Meerdere: zo zoomen dat ze allemaal in beeld zijn.
function focus() {
  const coordinates = props.focusCoordinates;
  if (!mapLoaded || !coordinates.length) return;

  if (coordinates.length === 1) {
    map.flyTo({ center: coordinates[0], zoom: Math.max(map.getZoom(), 13) });
  } else {
    const bounds = coordinates.reduce((box, point) => box.extend(point), new LngLatBounds(coordinates[0], coordinates[0]));
    map.fitBounds(bounds, { padding: 80, maxZoom: 13 });
  }
}

onMounted(() => {
  config.apiKey = 'cApA62qxPQu9Y4yNMLWF';

  map = new Map({
    container: mapContainer.value,
    style: '019bd0dc-c00b-77d7-9688-cd0bfe0ff037',
    center: [5.104480, 52.092878],
    zoom: 7,
    maxBounds: [[2, 50.5], [9, 53.6]],
    // Rechtsboven staat het inlogknopje, dus de kaartknoppen gaan naar rechtsonder
    navigationControl: 'bottom-right',
    geolocateControl: 'bottom-right',
  });

  map.on('load', () => {
    // REISTIJD-KAART: eerst toegevoegd, dus onder de stippen. Grootste gebied eerst, kleinste erbovenop.
    map.addSource('travel-area', { type: 'geojson', data: props.area ?? EMPTY });
    map.addLayer({
      id: 'travel-area-fill',
      type: 'fill',
      source: 'travel-area',
      paint: {
        'fill-color': ['match', ['get', 'minutes'], 15, '#22c55e', 30, '#eab308', '#f97316'],
        'fill-opacity': 0.18,
      },
    });
    map.addLayer({
      id: 'travel-area-line',
      type: 'line',
      source: 'travel-area',
      paint: {
        'line-color': ['match', ['get', 'minutes'], 15, '#16a34a', 30, '#ca8a04', '#ea580c'],
        'line-width': 1.5,
        'line-opacity': 0.7,
      },
    });

    map.addSource('companies', {
      type: 'geojson',
      data: toGeoJSON(props.points),
      cluster: true,
      clusterRadius: 50,
    });

    // CLUSTERS: groter naarmate er meer vestigingen in zitten
    map.addLayer({
      id: 'clusters',
      type: 'circle',
      source: 'companies',
      filter: ['has', 'point_count'],
      paint: {
        'circle-radius': ['step', ['get', 'point_count'], 18, 10, 24, 50, 30],
        'circle-color': '#1c1c1c',
        'circle-stroke-width': 3,
        'circle-stroke-color': '#ffffff',
      },
    });

    // CLUSTER AANTAL
    map.addLayer({
      id: 'cluster-count',
      type: 'symbol',
      source: 'companies',
      filter: ['has', 'point_count'],
      layout: {
        'text-field': '{point_count_abbreviated}',
        'text-size': 16,
      },
      paint: {
        'text-color': '#ffffff',
      },
    });

    // LOSSE PUNTEN
    map.addLayer({
      id: 'unclustered-point',
      type: 'circle',
      source: 'companies',
      filter: ['!', ['has', 'point_count']],
      paint: {
        'circle-radius': ['case', ['get', 'open'], 7, 9],
        // Grijs = geen (passende) vacature (alleen bij "Alle bedrijven")
        'circle-color': ['case', ['get', 'open'], COLOR_OPEN, '#1c1c1c'],
        'circle-stroke-width': 2,
        'circle-stroke-color': '#ffffff',
      },
    });

    // GESELECTEERD PUNT: zelfde punt, maar groter en in de accentkleur
    map.addLayer({
      id: 'selected-point',
      type: 'circle',
      source: 'companies',
      filter: selectedFilter(),
      paint: {
        'circle-radius': 12,
        'circle-color': COLOR_SELECTED,
        'circle-stroke-width': 3,
        'circle-stroke-color': '#ffffff',
      },
    });

    // BEDRIJFSNAAM onder losse punten
    map.addLayer({
      id: 'company-label',
      type: 'symbol',
      source: 'companies',
      filter: ['!', ['has', 'point_count']],
      minzoom: 10,
      layout: {
        'text-field': ['get', 'name'],
        'text-size': 13,
        'text-offset': [0, 1.4],
        'text-anchor': 'top',
      },
      paint: {
        'text-color': '#1c1c1c',
        'text-halo-color': '#ffffff',
        'text-halo-width': 1.5,
      },
    });

    mapLoaded = true;
    focus(); // bijv. bij openen van een gedeelde link
  });

  map.on('click', 'unclustered-point', e => {
    const slug = e.features[0].properties.slug;
    // Je kijkt al naar deze stip, dus niet wegvliegen naar een andere vestiging
    if (slug !== props.selectedSlug) skipNextFocus = true;
    emit('select', slug);
  });

  // Klik op een cluster: inzoomen tot het cluster uit elkaar valt
  map.on('click', 'clusters', async e => {
    const feature = e.features[0];
    const zoom = await map.getSource('companies').getClusterExpansionZoom(feature.properties.cluster_id);
    map.easeTo({ center: feature.geometry.coordinates, zoom });
  });

  // Cursor wordt een handje boven klikbare punten
  for (const layer of ['unclustered-point', 'clusters']) {
    map.on('mouseenter', layer, () => {
      map.getCanvas().style.cursor = 'pointer';
    });
    map.on('mouseleave', layer, () => {
      map.getCanvas().style.cursor = '';
    });
  }
});

onUnmounted(() => {
  map?.remove();
});

// Zoekresultaat of filters veranderd: punten op de kaart bijwerken
watch(() => props.points, points => {
  if (mapLoaded) map.getSource('companies').setData(toGeoJSON(points));
});

// Reistijd-kaart aan, uit of veranderd; bij aanzetten alles in beeld
watch(() => props.area, area => {
  if (!mapLoaded) return;
  map.getSource('travel-area').setData(area ?? EMPTY);
  const outer = area?.features?.[0]?.geometry?.coordinates?.flat(Infinity);
  if (outer?.length) {
    const lngs = outer.filter((_, index) => index % 2 === 0);
    const lats = outer.filter((_, index) => index % 2 === 1);
    map.fitBounds([[Math.min(...lngs), Math.min(...lats)], [Math.max(...lngs), Math.max(...lats)]], { padding: 60 });
  }
});

// Ander bedrijf geselecteerd: markeren
watch(() => props.selectedSlug, () => {
  if (mapLoaded) map.setFilter('selected-point', selectedFilter());
});

// "Thuis"-marker op het vertrekpunt van de student
let originMarker = null;
function placeOriginMarker() {
  originMarker?.remove();
  originMarker = null;
  if (!map || !props.origin) return;

  const element = document.createElement('div');
  element.className = 'origin-marker';
  element.title = 'Je vertrekpunt';
  element.innerHTML = '<i class="bi bi-house-door-fill"></i>';
  originMarker = new Marker({ element }).setLngLat(props.origin).addTo(map);
}
watch(() => props.origin?.join(','), placeOriginMarker);
onMounted(placeOriginMarker);

// Ander bedrijf of andere vacature geopend: ernaartoe
watch(() => JSON.stringify(props.focusCoordinates), () => {
  if (skipNextFocus) {
    skipNextFocus = false;
    return;
  }
  focus();
});
</script>

<style scoped>
.map {
  position: absolute;
  inset: 0;
}

/* :deep, want MapLibre voegt de marker zelf toe (buiten Vue om) */
.map :deep(.origin-marker) {
  display: grid;
  place-items: center;
  width: 30px;
  height: 30px;
  border: 3px solid white;
  border-radius: 50%;
  background: var(--accent);
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
  color: var(--accent-ink);
  font-size: 14px;
}
</style>
