<script setup>
import {onMounted, defineProps, defineEmits, defineExpose, ref} from "vue";

const emit = defineEmits(['closeSidebar'])
let props = defineProps({isOpen:Boolean});

const contactOpen = ref(false);
defineExpose({fillData})

let name= ref("");
let description = ref("")
let general_contact = ref([]);
let contact_persons = ref([]);
let address = ref([]);

function fillData(data)
{
  contactOpen.value = false;
  name.value = data.properties.name;
  description.value = data.properties.description;
  general_contact.value = data.properties.general_contact ? JSON.parse(data.properties.general_contact) : []
  address.value = data.properties.address ? JSON.parse(data.properties.address) : data.properties.address
  contact_persons.value = data.properties.contact_persons ? JSON.parse(data.properties.contact_persons) : []
}

function toggleContact()
{
    contactOpen.value = !contactOpen.value;

    if(contactOpen.value == true)
    {
      // Data vullen
    }
}



</script>

<template>
  <div class="sidebar" :class="{open: props.isOpen}">
    <div class="close_button" @click="$emit('closeSidebar')">
      x
    </div>
    <h2 v-text="name"></h2>
    <p v-text="description"></p>

    <div class="contact" :class="{open: contactOpen}">

    </div>
    <div class="accordion" @click="toggleContact">
      Contactgegevens <i class="bi" :class="contactOpen ? 'bi-chevron-up' : 'bi-chevron-left'"></i>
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
    overflow: hidden;
    overflow-y: scroll;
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

  .sidebar .accordion
  {
    bottom: 0;
    width: calc(100% - 60px);
    position: absolute;
    border-top: 1px solid #e3e3e3;
    color: white;
    font-size: 15px;
    height: 21px;
    padding: 15px 30px;
    cursor: pointer;
    z-index: 1000;
  }

  .accordion i
  {
    float: right;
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


  .contact
  {
    position: absolute;
    width: 100%;
    height: calc(100vh - 51px);
    background: red;
    top: 0;
    transition: .5s;
    transform: translateY(100vh);
    z-index: 10;
    opacity: 0;
    display: none;
  }

  .contact.open
  {
    opacity: 1;
    display: block;
    transform: translateY(0);
  }

</style>