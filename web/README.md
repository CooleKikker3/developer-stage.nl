# developer-stage.nl – web

Vue 3 + Vite. Zie de [README in de hoofdmap](../README.md) om alles op te starten.

```sh
npm install
npm run dev     # ontwikkelen, verwacht de API op http://127.0.0.1:8000
npm run build   # productie-build in dist/
```

In productie draait de API meestal op een ander adres. Zet dat dan in `web/.env.production`:

```
VITE_API_URL=https://api.developer-stage.nl/api
```

## Opbouw

| Bestand                         | Wat                                                        |
|---------------------------------|------------------------------------------------------------|
| `src/App.vue`                   | Laadt bedrijven, houdt zoekterm/filters/selectie bij, URL-sync |
| `src/components/Map.vue`        | MapTiler-kaart: één stip per vestiging met vacature        |
| `src/components/Sidebar.vue`    | Bedrijf met zijn vacatures, vestigingen en contactgegevens |
| `src/components/VacancyCard.vue`| Eén vacature: soort, locaties, keurmerk, link, bewaren, delen |
| `src/components/CompanyReviews.vue` | Stage-ervaringen lezen en schrijven                    |
| `src/components/SearchBar.vue`  | Zoekbalk met resultatenlijst en filterknop                 |
| `src/components/FilterPanel.vue`| Filters op soort stage, niveau, start, werkvorm, vergoeding, techniek |
| `src/components/MyInternships.vue` | "Mijn stages": bewaarde vacatures per status met notities |
| `src/components/UserMenu.vue`   | Inloggen / Mijn stages / uitloggen                         |
| `src/components/AuthModal.vue`  | Inlog- en registratieformulier                             |
| `src/api.js`                    | `fetch`-wrapper die het token meestuurt                    |
| `src/auth.js`                   | Gedeelde inlogstatus                                       |
| `src/applications.js`           | Gedeelde "Mijn stages"-gegevens                            |
| `src/urlState.js`               | Filters en geselecteerd bedrijf ↔ URL                      |
| `src/labels.js`                 | Nederlandse namen voor niveaus, statussen, enz.            |
| `src/format.js`                 | Datums: "3 dagen geleden", "12 oktober 2026"               |
