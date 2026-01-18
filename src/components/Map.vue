<template>
  <div class="map-wrap">
    <div class="map" ref="mapContainer"></div>
  </div>
</template>

<script setup>
import {Map, MapStyle, config, LngLat, LngLatBounds, helpers} from '@maptiler/sdk';
import { shallowRef, onMounted, onUnmounted, markRaw } from 'vue';
import '@maptiler/sdk/dist/maptiler-sdk.css';

const mapContainer = shallowRef(null);
let map = null;

onMounted(() => {
  config.apiKey = 'cApA62qxPQu9Y4yNMLWF';

  const initialState = { lng: 5.104480, lat: 52.092878, zoom: 4};

  map = new Map({
    container: mapContainer.value,
    style: "019bd0dc-c00b-77d7-9688-cd0bfe0ff037",
    center: [initialState.lng, initialState.lat],
    zoom: initialState.zoom,
    maxBounds: [[2, 50.5], [9, 53.6]],
  });

  map.on('load', async function()
  {
    map.addSource('companies', {
      type: 'geojson',
      data: {
        type: "FeatureCollection",
        features: [
          {
            type: "Feature",
            geometry: {
              type: "Point",
              coordinates: [5.12142, 52.090737]
            }
          },
          {
            type: "Feature",
            geometry: {
              type: "Point",
              coordinates: [5.02142, 52.090737]
            }
          }
        ]
      },
      cluster: true,
      clusterRadius: 50
    });

    // CLUSTERS
    map.addLayer({
      id: 'clusters',
      type: 'circle',
      source: 'companies',
      filter: ['has', 'point_count'],
      paint: {
        'circle-radius': 20,
        'circle-color': '#1c1c1c'
      }
    });

    // CLUSTER AANTAL
    map.addLayer({
      id: 'cluster-count',
      type: 'symbol',
      source: 'companies',
      filter: ['has', 'point_count'],
      layout: {
        'text-field': '{point_count_abbreviated}',
        'text-size': 20,
      },
      paint: {
        'text-color': '#ffffff'
      }
    });

    // LOSSE PUNTEN
    map.addLayer({
      id: 'unclustered-point',
      type: 'circle',
      source: 'companies',
      filter: ['!', ['has', 'point_count']],
      paint: {
        'circle-radius': 10,
        'circle-color': '#1c1c1c'
      }
    });


})

    onUnmounted(() => {
      map.value?.remove();
    })



})
</script>

<style scoped>
.map-wrap {
  position: relative;
  width: 100%;
  height: calc(100vh); /* calculate height of the screen minus the heading */
}

.map {
  position: absolute;
  width: 100%;
  height: 100%;
}
</style>