import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'

// https://vite.dev/config/
export default defineConfig({
  plugins: [
    vue(),
    vueDevTools(),
  ],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url))
    },
  },
  server: {
    // Tijdens ontwikkelen gaat /api/... door naar Laravel (php artisan serve).
    // Zo draaien web en api op "hetzelfde" adres en heb je geen CORS-gedoe.
    proxy: {
      '/api': 'http://127.0.0.1:8000',
      // Bestanden voor zoekmachines. /bedrijven/..., /vacatures/... en /stages/... serveert Vite lokaal
      // gewoon als de kaart; live doet Laravel dat, met de gegevens erin voor zoekmachines.
      '/sitemap.xml': 'http://127.0.0.1:8000',
      '/robots.txt': 'http://127.0.0.1:8000',
      '/llms.txt': 'http://127.0.0.1:8000',
    },
  },
})
