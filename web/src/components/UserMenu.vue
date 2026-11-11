<script setup>
import { ref, computed } from 'vue';
import { auth, logout } from '@/auth';
import { applications } from '@/applications';
import { openPass, passEnabled } from '@/pass';
import { openLegal } from '@/legal';

const emit = defineEmits(['login', 'open-my-internships', 'post-vacancy', 'open-alerts', 'open-checks', 'delete-account']);

// Het beheerpaneel draait in Laravel (Filament), niet in deze Vue-app
const ADMIN_URL = import.meta.env.VITE_ADMIN_URL ?? 'http://127.0.0.1:8000/admin';

const menuOpen = ref(false);
const savedCount = computed(() => Object.keys(applications).length);

async function onLogout() {
  menuOpen.value = false;
  await logout();
}
</script>

<template>
  <div class="user-menu">
    <button class="pill post" @click="emit('post-vacancy')">
      <i class="bi bi-plus-lg"></i>
      <span class="label">Vacature plaatsen</span>
    </button>

    <button v-if="!auth.user" class="pill" @click="emit('login')">
      <i class="bi bi-person-circle"></i>
      <span class="label">Inloggen</span>
    </button>

    <template v-else>
      <button class="pill internships" @click="emit('open-my-internships')">
        <i class="bi bi-bookmark-heart"></i>
        <span class="label">Mijn stages</span>
        <span v-if="savedCount" class="count">{{ savedCount }}</span>
      </button>

      <div class="account">
        <button
          class="avatar"
          :aria-expanded="menuOpen"
          :aria-label="'Account van ' + auth.user.name"
          @click="menuOpen = !menuOpen"
        >
          {{ auth.user.name.charAt(0).toUpperCase() }}
        </button>
        <div v-if="menuOpen" class="dropdown">
          <p>
            <strong>{{ auth.user.name }}</strong>
            <span>{{ auth.user.email }}</span>
          </p>
          <!-- Op mobiel staat "Mijn stages" hier in plaats van als losse knop -->
          <button class="mobile-only" @click="menuOpen = false; emit('open-my-internships')">
            <i class="bi bi-bookmark-heart"></i> Mijn stages<template v-if="savedCount"> ({{ savedCount }})</template>
          </button>
          <template v-if="!auth.user.is_company">
            <template v-if="passEnabled">
              <div v-if="auth.user.has_pass" class="pass-owned"><i class="bi bi-patch-check-fill"></i> Je hebt de Stagepas</div>
              <button v-else class="pass-buy" @click="menuOpen = false; openPass()">
                <i class="bi bi-stars"></i> Stagepas: meer uit je zoektocht
              </button>
            </template>
            <button v-if="passEnabled && auth.user.has_pass" @click="menuOpen = false; emit('open-checks')">
              <i class="bi bi-file-earmark-check"></i> Mijn brief- en CV-checks
            </button>
            <button @click="menuOpen = false; emit('open-alerts')"><i class="bi bi-bell"></i> Stage-alerts</button>
          </template>
          <a v-if="auth.user.is_admin" :href="ADMIN_URL" target="_blank" rel="noopener">
            <i class="bi bi-gear"></i> Beheer
          </a>
          <button @click="menuOpen = false; openLegal('terms')"><i class="bi bi-file-text"></i> Voorwaarden en privacy</button>
          <button @click="onLogout"><i class="bi bi-box-arrow-right"></i> Uitloggen</button>
          <button v-if="!auth.user.is_admin" class="delete" @click="menuOpen = false; emit('delete-account')">
            <i class="bi bi-trash"></i> Account verwijderen
          </button>
        </div>
      </div>
    </template>
  </div>
</template>

<style scoped>
.user-menu {
  display: flex;
  align-items: center;
  gap: 8px;
}

.pill {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 46px;
  padding: 0 16px;
  border: none;
  border-radius: 12px;
  background: var(--panel);
  box-shadow: var(--shadow);
  color: var(--text);
  font: inherit;
  font-size: 15px;
  cursor: pointer;
}

.pill:hover {
  background: var(--panel-hover);
}

.pill i {
  font-size: 18px;
}

.count {
  min-width: 20px;
  padding: 0 6px;
  border-radius: 10px;
  background: var(--accent);
  color: var(--accent-ink);
  font-size: 12px;
  font-weight: 700;
  line-height: 20px;
}

.account {
  position: relative;
}

.avatar {
  width: 46px;
  height: 46px;
  border: none;
  border-radius: 50%;
  background: var(--surface);
  box-shadow: var(--shadow);
  color: var(--text);
  font: inherit;
  font-weight: 700;
  cursor: pointer;
}

.dropdown {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  min-width: 220px;
  padding: 6px;
  border-radius: 12px;
  background: var(--panel);
  box-shadow: var(--shadow);
}

.dropdown p {
  display: flex;
  flex-direction: column;
  margin: 0;
  padding: 10px 12px;
  border-bottom: 1px solid var(--border);
  font-size: 14px;
}

.dropdown p span {
  color: var(--muted);
  font-size: 13px;
}

.dropdown a,
.dropdown button {
  display: flex;
  box-sizing: border-box;
  color: inherit;
  text-decoration: none;
  gap: 8px;
  width: 100%;
  margin-top: 4px;
  padding: 10px 12px;
  border: none;
  border-radius: 8px;
  background: none;
  font: inherit;
  font-size: 14px;
  text-align: left;
  cursor: pointer;
}

.dropdown a:hover,
.dropdown button:hover {
  background: var(--panel-hover);
}

.dropdown .delete {
  color: var(--danger);
}

.dropdown .pass-buy {
  color: var(--accent);
  font-weight: 600;
}

.pass-owned {
  display: flex;
  gap: 8px;
  margin-top: 4px;
  padding: 10px 12px;
  color: var(--accent);
  font-size: 13px;
  font-weight: 600;
}

/* Mobiel: alleen iconen, zodat de zoekbalk ruimte heeft */
/* Opvallend: zo zien bedrijven (en studenten) dat ze iets kunnen plaatsen */
.pill.post {
  background: var(--accent);
  color: var(--accent-ink);
}

.pill.post:hover {
  background: var(--accent);
  filter: brightness(1.1);
}

.dropdown .mobile-only {
  display: none;
}

@media (max-width: 700px) {
  /* Smal scherm: alleen iconen, en "Mijn stages" in het accountmenu */
  .label,
  .pill.internships {
    display: none;
  }

  .dropdown .mobile-only {
    display: flex;
  }

  .pill {
    position: relative;
    padding: 0 13px;
  }

  .count {
    position: absolute;
    top: -6px;
    right: -6px;
  }
}
</style>
