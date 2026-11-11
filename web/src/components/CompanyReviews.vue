<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { api, ApiError } from '@/api';
import { auth } from '@/auth';
import { timeAgo } from '@/format';
import { openPass, passEnabled } from '@/pass';

const props = defineProps({
  company: { type: Object, required: true },
});
const emit = defineEmits(['login-required']);

// Zonder verkochte Stagepas zijn de reviews gratis na inloggen
function unlock() {
  if (passEnabled.value) openPass('reviews');
  else emit('login-required');
}

const reviews = ref([]);
const loading = ref(false);
const editing = ref(false);
const saving = ref(false);
const errors = ref({});
const form = reactive({ rating: 0, title: '', body: '' });

const mine = computed(() => reviews.value.find(review => review.is_mine));

// Zonder Stagepas: sterren en titel wel, de tekst niet (de API stuurt hem dan ook niet mee)
const lockedCount = computed(() => reviews.value.filter(review => review.locked).length);

const summary = computed(() => {
  if (!reviews.value.length) return props.company.rating;
  const total = reviews.value.reduce((sum, review) => sum + review.rating, 0);
  return { average: Math.round((total / reviews.value.length) * 10) / 10, count: reviews.value.length };
});

async function load() {
  loading.value = true;
  try {
    const { data } = await api(`/companies/${props.company.slug}/reviews`);
    reviews.value = data;
  } catch (error) {
    reviews.value = [];
    console.error(error);
  } finally {
    loading.value = false;
  }
}

// Opnieuw laden bij een ander bedrijf, na in- of uitloggen (voor "jouw review") en na het kopen van de pas
watch(() => [props.company.slug, auth.user?.id, auth.user?.has_pass], () => {
  editing.value = false;
  load();
}, { immediate: true });

function startWriting() {
  if (!auth.user) {
    emit('login-required');
    return;
  }
  Object.assign(form, mine.value
    ? { rating: mine.value.rating, title: mine.value.title, body: mine.value.body }
    : { rating: 0, title: '', body: '' });
  errors.value = {};
  editing.value = true;
}

async function submit() {
  if (!form.rating) {
    errors.value = { rating: ['Kies hoeveel sterren je geeft.'] };
    return;
  }
  saving.value = true;
  errors.value = {};
  try {
    await api(`/companies/${props.company.slug}/review`, { method: 'PUT', body: { ...form } });
    editing.value = false;
    await load();
  } catch (error) {
    errors.value = error instanceof ApiError ? error.errors : { body: ['Er ging iets mis. Probeer het opnieuw.'] };
  } finally {
    saving.value = false;
  }
}

async function remove() {
  if (!confirm('Weet je zeker dat je je review wilt verwijderen?')) return;
  await api(`/companies/${props.company.slug}/review`, { method: 'DELETE' });
  await load();
}
</script>

<template>
  <section class="reviews">
    <p v-if="summary.count" class="average">
      <span class="stars" :aria-label="`${summary.average} van 5 sterren`">
        <i v-for="n in 5" :key="n" class="bi" :class="summary.average >= n - 0.25 ? 'bi-star-fill' : summary.average >= n - 0.75 ? 'bi-star-half' : 'bi-star'"></i>
      </span>
      <strong>{{ summary.average.toString().replace('.', ',') }}</strong>
      <span>gemiddeld uit {{ summary.count }} {{ summary.count === 1 ? 'review' : 'reviews' }}</span>
    </p>

    <!-- Schrijven / bewerken -->
    <form v-if="editing" class="form" @submit.prevent="submit">
      <div class="rating-input" role="radiogroup" aria-label="Aantal sterren">
        <button
          v-for="n in 5"
          :key="n"
          type="button"
          role="radio"
          :aria-checked="form.rating === n"
          :aria-label="`${n} ${n === 1 ? 'ster' : 'sterren'}`"
          @click="form.rating = n"
        >
          <i class="bi" :class="form.rating >= n ? 'bi-star-fill' : 'bi-star'"></i>
        </button>
      </div>
      <small v-if="errors.rating" class="error">{{ errors.rating[0] }}</small>

      <input v-model="form.title" type="text" maxlength="100" placeholder="Korte titel, bijv. 'Veel geleerd van het team'" required />
      <small v-if="errors.title" class="error">{{ errors.title[0] }}</small>

      <textarea
        v-model="form.body"
        rows="5"
        maxlength="3000"
        placeholder="Hoe was je stage? Begeleiding, wat je leerde, sfeer, tips voor de volgende stagiair…"
        required
      ></textarea>
      <small v-if="errors.body" class="error">{{ errors.body[0] }}</small>

      <p class="anonymous">
        <i class="bi bi-incognito"></i>
        Je review wordt anoniem geplaatst. Andere studenten en het bedrijf zien je naam niet.
      </p>

      <div class="form-actions">
        <button type="submit" class="primary" :disabled="saving">{{ saving ? 'Opslaan…' : 'Plaatsen' }}</button>
        <button type="button" class="link" @click="editing = false">Annuleren</button>
      </div>
    </form>

    <button v-else class="write" @click="startWriting">
      <i class="bi bi-pencil-square"></i>
      {{ mine ? 'Bewerk je review' : 'Schrijf een review over je stage' }}
    </button>

    <!-- Lezen -->
    <p v-if="loading" class="hint">Reviews laden…</p>
    <p v-else-if="!reviews.length" class="hint">Nog geen reviews. Heb jij hier stage gelopen? Deel je ervaring!</p>

    <button v-if="lockedCount" class="unlock" @click="unlock">
      <i class="bi bi-unlock"></i>
      <span>
        <strong>Lees wat stagiairs écht schreven</strong>
        {{ lockedCount === 1 ? 'Deze review is' : `Deze ${lockedCount} reviews zijn` }} volledig te lezen {{ passEnabled ? 'met de Stagepas' : 'als je inlogt' }}.
      </span>
    </button>

    <article v-for="review in reviews" :key="review.id" class="review">
      <div class="review-header">
        <span class="stars small" :aria-label="`${review.rating} van 5 sterren`">
          <i v-for="n in 5" :key="n" class="bi" :class="review.rating >= n ? 'bi-star-fill' : 'bi-star'"></i>
        </span>
        <strong>{{ review.title }}</strong>
      </div>
      <p v-if="review.locked" class="locked-text" :aria-label="passEnabled ? 'Tekst alleen met de Stagepas' : 'Tekst alleen na inloggen'">
        <span>Deze stagiair vertelt over de begeleiding, wat er geleerd is en hoe de sfeer in het team was.</span>
        <button class="link" @click="unlock"><i class="bi bi-lock-fill"></i> {{ passEnabled ? 'Lees met de Stagepas' : 'Log in om te lezen' }}</button>
      </p>
      <p v-else>{{ review.body }}</p>
      <small>
        <i class="bi bi-incognito"></i> Anonieme stagiair · {{ timeAgo(review.created_at) }}
        <template v-if="review.is_mine">
          · <button class="link" @click="startWriting">Bewerken</button>
          · <button class="link danger" @click="remove">Verwijderen</button>
        </template>
      </small>

      <p v-if="review.locked && review.has_company_response" class="locked-response">
        <i class="bi bi-reply"></i> {{ props.company.name }} heeft gereageerd
      </p>
      <div v-if="review.company_response" class="response">
        <strong><i class="bi bi-reply"></i> Reactie van {{ props.company.name }}</strong>
        <p>{{ review.company_response }}</p>
      </div>
    </article>
  </section>
</template>

<style scoped>
.unlock {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  width: 100%;
  margin: 0 0 12px;
  padding: 12px 14px;
  border: 1px solid var(--accent);
  border-radius: 12px;
  background: var(--accent-soft);
  color: var(--text-soft);
  font: inherit;
  font-size: 13px;
  line-height: 1.45;
  text-align: left;
  cursor: pointer;
}

.unlock i {
  color: var(--accent-light);
  font-size: 20px;
}

.unlock strong {
  display: block;
  color: var(--text);
  font-size: 14px;
}

.locked-text {
  position: relative;
}

.locked-text span {
  filter: blur(4px);
  user-select: none;
}

.locked-text .link {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  color: var(--accent-light);
  font-weight: 600;
}

.locked-response {
  margin: 8px 0 0;
  color: var(--muted);
  font-size: 13px;
}

.average {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  margin: 0 0 12px;
  font-size: 14px;
  color: var(--text-soft);
}

.average strong {
  color: var(--text);
}

.stars {
  display: inline-flex;
  gap: 2px;
  color: var(--star);
}

.stars.small {
  font-size: 12px;
}

.write {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  margin-bottom: 12px;
  padding: 10px 14px;
  border: 1px dashed var(--border);
  border-radius: 10px;
  background: none;
  color: var(--text);
  font: inherit;
  font-size: 14px;
  cursor: pointer;
}

.write:hover {
  background: var(--surface-hover);
}

.form {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 16px;
}

.rating-input {
  display: flex;
  gap: 4px;
}

.rating-input button {
  padding: 2px;
  border: none;
  background: none;
  color: var(--star);
  font-size: 24px;
  cursor: pointer;
}

.form input,
.form textarea {
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: 8px;
  background: var(--surface-hover);
  color: var(--text);
  font: inherit;
  font-size: 14px;
}

.form textarea {
  resize: vertical;
}

.anonymous {
  display: flex;
  gap: 8px;
  margin: 0;
  font-size: 13px;
  color: var(--muted);
}

.form-actions {
  display: flex;
  align-items: center;
  gap: 14px;
}

.primary {
  padding: 9px 18px;
  border: none;
  border-radius: 8px;
  background: var(--accent);
  color: var(--accent-ink);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.primary:disabled {
  opacity: 0.6;
}

.link {
  padding: 0;
  border: none;
  background: none;
  color: var(--accent-light);
  font: inherit;
  cursor: pointer;
}

.link.danger {
  color: var(--danger);
}

.error {
  color: #ff7b7b;
  font-size: 13px;
}

.hint {
  margin: 0 0 8px;
  font-size: 14px;
  color: var(--muted);
}

.review {
  padding: 12px 0;
  border-top: 1px solid var(--border);
}

.review-header {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.review p {
  margin: 6px 0;
  font-size: 14px;
  line-height: 1.6;
  color: var(--text-soft);
  white-space: pre-line;
}

.response {
  margin-top: 10px;
  padding: 10px 12px;
  border-left: 3px solid var(--border);
  border-radius: 0 8px 8px 0;
  background: var(--surface-hover);
  font-size: 13px;
}

.response p {
  margin: 4px 0 0;
  font-size: 13px;
}

.review small {
  font-size: 13px;
  color: var(--muted);
}
</style>
