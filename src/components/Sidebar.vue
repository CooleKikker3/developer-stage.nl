<script setup>
import {onMounted, defineProps, defineEmits} from "vue";

const emit = defineEmits(['closeSidebar'])
let props = defineProps({isOpen:Boolean});

</script>

<template>
  <div class="sidebar" :class="{open: props.isOpen}">
    <div class="close_button" @click="$emit('closeSidebar')">
      x
    </div>
  </div>
</template>

<style scoped>
  .sidebar
  {
    position: absolute;
    height: 100vh;
    left: 0;
    width: 0%;
    background-color: black;
    z-index: 1000;
    transition: 0.5s;
  }

  .sidebar.open
  {
    width: 25%;
  }

  .close_button
  {
    position: relative;
    color: red;
    float: right;
    cursor: pointer;
    margin: 15px;
    font-size: 30px;
  }
</style>