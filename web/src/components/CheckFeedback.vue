<script setup>
// Feedback van een brief- en CV-check: score, samenvatting en per onderdeel inklapbare punten.
// Gebruikt in de check zelf (LetterCheckModal) en in het overzicht (ChecksModal).
const props = defineProps({
  feedback: { type: Object, required: true },
});

const SECTIONS = [
  ['strengths', 'Wat al goed is', 'bi-hand-thumbs-up'],
  ['improvements', 'Verbeterpunten voor je brief', 'bi-pencil'],
  ['missing_for_vacancy', 'Wat de vacature vraagt en nog mist', 'bi-search'],
  ['cv_tips', 'Tips voor je CV', 'bi-person-vcard'],
];
</script>

<template>
  <div class="score">
    <strong>{{ props.feedback.score }}<small>/10</small></strong>
    <p>{{ props.feedback.summary }}</p>
  </div>
  <section v-for="[key, title, icon] in SECTIONS" v-show="props.feedback[key]?.length" :key="key">
    <h3><i class="bi" :class="icon"></i> {{ title }}</h3>
    <!-- Titel altijd zichtbaar, uitleg uitklapbaar. Oudere feedback is alleen tekst. -->
    <div class="points">
      <template v-for="(item, index) in props.feedback[key]" :key="index">
        <details v-if="typeof item === 'object'" class="point">
          <summary>{{ item.title }}</summary>
          <p>{{ item.detail }}</p>
        </details>
        <p v-else class="point plain">{{ item }}</p>
      </template>
    </div>
  </section>
</template>

<style scoped>
.score {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 14px 16px;
  border-radius: 12px;
  background: var(--accent-soft);
}

.score strong {
  color: var(--accent);
  font-size: 34px;
  line-height: 1;
  white-space: nowrap;
}

.score small {
  color: var(--muted);
  font-size: 15px;
}

.score p {
  margin: 0;
  font-size: 14px;
  line-height: 1.5;
}

section h3 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0 0 6px;
  font-size: 15px;
}

section h3 i {
  color: var(--accent);
}

.points {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.point {
  border: 1px solid var(--border);
  border-radius: 10px;
  font-size: 14px;
}

.point summary {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 9px 12px;
  font-weight: 600;
  list-style: none;
  cursor: pointer;
}

.point summary::-webkit-details-marker {
  display: none;
}

/* Pijltje dat meedraait bij openklappen */
.point summary::after {
  content: '';
  width: 7px;
  height: 7px;
  margin-left: auto;
  border-right: 2px solid var(--muted);
  border-bottom: 2px solid var(--muted);
  transform: rotate(45deg);
  transition: transform 0.15s;
}

.point[open] summary::after {
  transform: rotate(-135deg);
}

.point summary:hover {
  background: var(--panel-hover);
  border-radius: 10px;
}

.point p {
  margin: 0;
  padding: 0 12px 10px;
  color: var(--text-soft);
  line-height: 1.55;
}

.point.plain {
  padding: 9px 12px;
  color: var(--text-soft);
  line-height: 1.55;
}

</style>
