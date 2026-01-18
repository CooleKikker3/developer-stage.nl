<template>
  <div class="map-wrap">
    <div class="map" ref="mapContainer"></div>
  </div>
</template>

<script setup>
import {Map, MapStyle, config, LngLat, LngLatBounds} from '@maptiler/sdk';
import { shallowRef, onMounted, onUnmounted, markRaw } from 'vue';
import '@maptiler/sdk/dist/maptiler-sdk.css';

const mapContainer = shallowRef(null);
const map = shallowRef(null);

onMounted(() => {
  config.apiKey = 'cApA62qxPQu9Y4yNMLWF';

  const initialState = { lng: 5.104480, lat: 52.092878, zoom: 4};

  map.value = markRaw(new Map({
    container: mapContainer.value,
    style: "019bc63a-5e57-7771-8c4b-2b27399e7eef",
    center: [initialState.lng, initialState.lat],
    zoom: initialState.zoom,
    maxBounds: [[2, 50], [9, 54]],
  }));

}),
    onUnmounted(() => {
      map.value?.remove();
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