<script setup>
import {onMounted, defineProps, defineEmits, defineExpose, ref} from "vue";

const emit = defineEmits(['closeSidebar'])
let props = defineProps({isOpen:Boolean});
defineExpose({fillData})

let name= ref("");
let description = ref("")
function fillData(data)
{
  name.value = data.properties.name;
  description.value = data.properties.description;
}

</script>

<template>
  <div class="sidebar" :class="{open: props.isOpen}">
    <div class="close_button" @click="$emit('closeSidebar')">
      x
    </div>
    <h2 v-text="name"></h2>
    <p v-text="description"></p>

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
    width: 100%;
    text-align: right;
    font-size: 30px;
  }

  .sidebar h2
  {
    position: relative;
    left: 0;
    cursor: pointer;
    margin: 15px;
    color: white;
    font-size: 20px;
  }

  .sidebar p
  {
    position: relative;
    left: 0;
    cursor: pointer;
    margin: 15px;
    color: white;
    font-size: 10px;
  }
</style>