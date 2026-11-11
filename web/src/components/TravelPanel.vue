<script setup>
import { ref } from 'vue';
import { travel, setOriginFromAddress, setOriginFromDevice, clearOrigin } from '@/travel';
import { TRAVEL_MODES } from '@/labels';
import { auth } from '@/auth';
import { requirePass, passEnabled } from '@/pass';

const emit = defineEmits(['login-required']);

// Reistijd-kaart aan/uit (Stagepas)
function toggleArea() {
  if (travel.showArea) {
    travel.showArea = false;
    return;
  }
  if (!auth.user) {
    emit('login-required');
    return;
  }
  if (requirePass('area')) travel.showArea = true;
}

const editing = ref(!travel.origin);
const query = ref('');
const searching = ref(false);

async function submit() {
  if (!query.value.trim()) return;
  searching.value = true;
  await setOriginFromAddress(query.value.trim());
  searching.value = false;
  if (!travel.error) {
    editing.value = false;
    query.value = '';
  }
}

function useDevice() {
  setOriginFromDevice();
  editing.value = false;
}

function remove() {
  clearOrigin();
  editing.value = true;
}
</script>

<template>
  <section class="travel" aria-label="Reistijd">
    <div class="modes" role="radiogroup" aria-label="Vervoer">
      <button
        v-for="(mode, key) in TRAVEL_MODES"
        :key="key"
        role="radio"
        :aria-checked="travel.mode === key"
        :class="{ on: travel.mode === key }"
        :title="mode.label"
        @click="travel.mode = key"
      >
        <i class="bi" :class="mode.icon"></i> {{ mode.label }}
      </button>
    </div>

    <!-- Vertrekpunt invullen -->
    <form v-if="editing || !travel.origin" class="origin-form" @submit.prevent="submit">
      <input
        v-model="query"
        type="text"
        placeholder="Reistijd vanaf… (adres of postcode)"
        aria-label="Vertrekpunt voor reistijd"
        autocomplete="postal-code"
      />
      <button type="submit" class="go" :disabled="searching" aria-label="Zoek vertrekpunt">
        <i class="bi" :class="searching ? 'bi-hourglass-split' : 'bi-arrow-right'"></i>
      </button>
      <button type="button" class="device" title="Gebruik mijn locatie" aria-label="Gebruik mijn locatie" @click="useDevice">
        <i class="bi bi-crosshair"></i>
      </button>
    </form>

    <!-- Vertrekpunt bekend -->
    <div v-else class="origin">
      <i class="bi bi-house-door"></i>
      <span class="label" :title="travel.origin.label">Vanaf {{ travel.origin.label }}</span>
      <button class="link" @click="editing = true">Wijzig</button>
      <button class="link" aria-label="Vertrekpunt wissen" title="Wissen" @click="remove"><i class="bi bi-x-lg"></i></button>
    </div>

    <button v-if="travel.origin && !editing" class="area-toggle" :class="{ on: travel.showArea }" role="switch" :aria-checked="travel.showArea" @click="toggleArea">
      <i class="bi bi-bullseye"></i>
      <span class="text">Toon wat je binnen 15, 30 en 45 min bereikt</span>
      <small v-if="passEnabled && !auth.user?.has_pass"><i class="bi bi-stars"></i> Stagepas</small>
      <span class="switch" aria-hidden="true"></span>
    </button>
    <div v-if="travel.showArea && travel.area" class="legend">
      <span><i class="dot d15"></i> 15 min</span>
      <span><i class="dot d30"></i> 30 min</span>
      <span><i class="dot d45"></i> 45 min</span>
      <span v-if="travel.areaEstimated" class="estimate">± schatting</span>
    </div>

    <p v-if="travel.error" class="error">{{ travel.error }}</p>
    <p v-else-if="travel.origin && travel.estimated" class="note">
      <i class="bi bi-info-circle"></i> Reistijden zijn een schatting op basis van de afstand.
    </p>
  </section>
</template>

<style scoped>
.travel {
  padding: 10px;
  border-radius: 12px;
  background: var(--panel);
  box-shadow: var(--shadow);
  font-size: 14px;
}

.area-toggle {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  margin-top: 8px;
  padding: 8px 10px;
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--panel);
  color: var(--text);
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  text-align: left;
  cursor: pointer;
}

.area-toggle:hover {
  border-color: var(--accent);
}

.area-toggle.on {
  border-color: var(--accent);
  background: var(--accent-soft);
}

.area-toggle > i {
  color: var(--accent);
}

.area-toggle .text {
  flex: 1;
}

/* Aan/uit-schakelaar */
.switch {
  position: relative;
  flex: none;
  width: 34px;
  height: 20px;
  border-radius: 999px;
  background: var(--border);
  transition: background 0.15s;
}

.switch::after {
  content: '';
  position: absolute;
  top: 2px;
  left: 2px;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: #fff;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
  transition: transform 0.15s;
}

.area-toggle.on .switch {
  background: var(--accent);
}

.area-toggle.on .switch::after {
  transform: translateX(14px);
}

.area-toggle small {
  display: flex;
  gap: 4px;
  padding: 1px 7px;
  border-radius: 999px;
  background: var(--accent-soft);
  color: var(--accent);
  font-size: 11px;
  font-weight: 600;
}

.legend {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 8px;
  color: var(--text-soft);
  font-size: 12px;
}

.legend span {
  display: flex;
  align-items: center;
  gap: 5px;
}

.dot {
  width: 12px;
  height: 12px;
  border-radius: 50%;
}

.d15 { background: #22c55e; }
.d30 { background: #eab308; }
.d45 { background: #f97316; }

.legend .estimate {
  color: var(--muted);
}

.modes {
  display: flex;
  gap: 4px;
  padding: 3px;
  border-radius: 8px;
  background: var(--panel-hover);
}

.modes button {
  display: flex;
  flex: 1;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 6px;
  border: none;
  border-radius: 6px;
  background: none;
  color: var(--text-soft);
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.modes button.on {
  background: var(--panel);
  color: var(--accent);
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
}

.origin-form {
  display: flex;
  gap: 6px;
  margin-top: 8px;
}

.origin-form input {
  flex: 1;
  min-width: 0;
  padding: 8px 10px;
  border: 1px solid var(--border);
  border-radius: 8px;
  font: inherit;
  font-size: 14px;
}

.origin-form input:focus {
  outline: 2px solid var(--accent);
  outline-offset: -1px;
  border-color: transparent;
}

.go,
.device {
  width: 36px;
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--panel);
  color: var(--text-soft);
  cursor: pointer;
}

.go {
  border-color: var(--accent);
  background: var(--accent);
  color: var(--accent-ink);
}

.origin {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 8px;
  padding: 0 4px;
}

.origin i {
  color: var(--accent);
}

.label {
  flex: 1;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.link {
  padding: 0;
  border: none;
  background: none;
  color: var(--accent);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
}

.error,
.note {
  margin: 6px 4px 0;
  font-size: 12px;
}

.error {
  color: var(--danger);
}

.note {
  color: var(--muted);
}
</style>
