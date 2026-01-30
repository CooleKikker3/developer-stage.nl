<template>
  <Sidebar @closeSidebar="closeSidebar" ref="sidebar" :isOpen="sidebarIsOpen" />
  <div class="map-wrap" :class="{sidebarIsOpen: sidebarIsOpen}">
    <div class="map" ref="mapContainer"></div>
  </div>
</template>

<script setup>
import {Map, MapStyle, config, LngLat, LngLatBounds, helpers, Popup} from '@maptiler/sdk';
import {shallowRef, onMounted, onUnmounted, markRaw, useTemplateRef, ref} from 'vue';
import '@maptiler/sdk/dist/maptiler-sdk.css';
import Sidebar from "@/components/Sidebar.vue";
let sidebarIsOpen = ref(false)

function openSidebar()
{
  sidebarIsOpen.value = true;
}

function closeSidebar()
{
  sidebarIsOpen.value = false;
}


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
      data: await fetch("data.json").then(res => res.json()),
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


    map.on('click', 'unclustered-point', function (e) {
      const coordinates = e.features[0].geometry.coordinates.slice();
      const description = e.features[0].properties.description;

      openSidebar(e.features[0]);
    });

    // Change the cursor to a pointer when the mouse is over the places layer.
    map.on('mouseenter', 'unclustered-point', function () {
      map.getCanvas().style.cursor = 'pointer';
    });

    // Change it back to a pointer when it leaves.
    map.on('mouseleave', 'unclustered-point', function () {
      map.getCanvas().style.cursor = '';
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
  width: 100%; /* (100% - sidebar width) */
  float: right;
  height: calc(100vh); /* calculate height of the screen minus the heading */
  transition: 0.5s;
}

.map-wrap.sidebarIsOpen {
  width: 75%;
}

.map {
  position: absolute;
  width: 100%;
  height: 100%;
}
</style>