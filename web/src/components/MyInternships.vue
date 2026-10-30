<script setup>
import { computed } from 'vue';
import { applications, saveApplication, removeApplication } from '@/applications';
import { STATUSES } from '@/labels';

const emit = defineEmits(['select', 'close']);

// Bewaarde vacatures gegroepeerd per status, in de volgorde van STATUSES.
// Titel en bedrijfsnaam komen mee van de API, want een gesloten vacature
// staat niet meer op de kaart maar wel in je lijst.
const groups = computed(() =>
  Object.entries(STATUSES)
    .map(([status, label]) => ({
      status,
      label,
      items: Object.values(applications).filter(application => application.status === status),
    }))
    .filter(group => group.items.length)
);

function changeStatus(application, event) {
  saveApplication(application.vacancy_id, { status: event.target.value });
}

// Notities pas opslaan als je het veld verlaat, niet bij elke toetsaanslag
function saveNotes(application, event) {
  const notes = event.target.value;
  if (notes !== (application.notes ?? '')) {
    saveApplication(application.vacancy_id, { notes });
  }
}
</script>

<template>
  <aside class="panel" aria-label="Mijn stages">
    <header>
      <h2>Mijn stages</h2>
      <button class="icon-button" aria-label="Sluiten" @click="emit('close')">
        <i class="bi bi-x-lg"></i>
      </button>
    </header>

    <div class="content">
      <p v-if="!groups.length" class="empty">
        Je hebt nog niets bewaard. Open een vacature op de kaart en klik op
        <strong><i class="bi bi-bookmark"></i> Bewaren</strong>.
      </p>

      <section v-for="group in groups" :key="group.status">
        <h3>{{ group.label }} <span>{{ group.items.length }}</span></h3>

        <article v-for="application in group.items" :key="application.vacancy_id" class="card">
          <div class="card-header">
            <button
              v-if="application.vacancy.is_active"
              class="name"
              @click="emit('select', application.company.slug, application.vacancy_id)"
            >
              {{ application.vacancy.title }}
              <small>{{ application.company.name }}</small>
            </button>
            <span v-else class="name closed">
              {{ application.vacancy.title }}
              <small>{{ application.company.name }} · Vacature niet meer actief</small>
            </span>
            <button
              class="remove"
              :aria-label="application.vacancy.title + ' verwijderen uit Mijn stages'"
              title="Verwijderen"
              @click="removeApplication(application.vacancy_id)"
            >
              <i class="bi bi-trash3"></i>
            </button>
          </div>

          <select :value="application.status" aria-label="Status" @change="changeStatus(application, $event)">
            <option v-for="(label, value) in STATUSES" :key="value" :value="value">{{ label }}</option>
          </select>

          <textarea
            :value="application.notes ?? ''"
            rows="2"
            placeholder="Notities, bijv. 'Gesprek op 12 maart om 10:00'"
            aria-label="Notities"
            @blur="saveNotes(application, $event)"
          ></textarea>
        </article>
      </section>
    </div>
  </aside>
</template>

<style scoped>
.panel {
  position: absolute;
  top: 0;
  right: 0;
  bottom: 0;
  z-index: 15;
  display: flex;
  flex-direction: column;
  width: min(var(--sidebar-width), 100%);
  background: var(--surface);
  color: var(--text);
  box-shadow: -4px 0 20px rgba(0, 0, 0, 0.25);
}

header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 24px 24px 8px;
}

h2 {
  margin: 0;
  font-size: 22px;
}

h3 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 10px;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--muted);
}

h3 span {
  padding: 0 7px;
  border-radius: 8px;
  background: var(--surface-hover);
  color: var(--text);
}

.icon-button {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: none;
  border-radius: 50%;
  background: transparent;
  color: var(--text);
  font-size: 18px;
  cursor: pointer;
}

.icon-button:hover {
  background: var(--surface-hover);
}

.content {
  flex: 1;
  overflow-y: auto;
  /* Ruimte voor de scrollbar altijd vrijhouden, anders verspringt alles als hij verschijnt */
  scrollbar-gutter: stable;
  scrollbar-width: thin;
  scrollbar-color: var(--border) transparent;
  padding: 8px 24px 24px;
}

.empty {
  color: var(--text-soft);
  font-size: 15px;
  line-height: 1.6;
}

section + section {
  margin-top: 24px;
}

.card {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 12px;
  border: 1px solid var(--border);
  border-radius: 10px;
}

.card + .card {
  margin-top: 8px;
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.name {
  padding: 0;
  border: none;
  background: none;
  color: var(--text);
  font: inherit;
  font-weight: 600;
  text-align: left;
  cursor: pointer;
}

button.name:hover {
  color: var(--accent-light);
}

.name {
  display: flex;
  flex-direction: column;
}

.name small {
  font-weight: normal;
  color: var(--muted);
}

.name.closed {
  color: var(--muted);
  cursor: default;
}

.remove {
  border: none;
  background: none;
  color: var(--muted);
  cursor: pointer;
}

.remove:hover {
  color: var(--danger);
}

select,
textarea {
  padding: 8px 10px;
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--surface-hover);
  color: var(--text);
  font: inherit;
  font-size: 14px;
}

textarea {
  resize: vertical;
}
</style>
