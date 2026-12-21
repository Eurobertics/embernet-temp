# embernet-chat-webclient — CLAUDE.md

## Projektrolle

**embernet-chat-webclient** ist das Web-Frontend für den EmberNet-Chat. Es besteht aus einem schlanken PHP/Symfony-Backend (Asset-Serving, Auth) und einer Vue 3 Single-Page-Application als eigentlicher UI. Der Benutzer schreibt Nachrichten, die per SSE-Stream von `embernet-hub` beantwortet werden.

## Tech Stack

### Backend
- **PHP 8.4** / **Symfony 8.0**
- **Twig** — rendert die HTML-Shell (`base.html.twig`)
- **pentatrion/vite-bundle** — bindet Vite-Assets in Symfony ein

### Frontend
- **Vue 3.5** — reaktive Komponenten
- **Vite 8.0** — Build-Tool, Hot-Module-Replacement im Dev-Mode
- **Bootstrap 5.3** — UI-Styling
- **@vitejs/plugin-vue** — Vue-SFC-Unterstützung
- **vite-plugin-symfony** — Integration mit Symfony Asset-Pipeline

## Verzeichnisstruktur

```
assets/                        # Vue-Quellcode (wird von Vite gebaut)
├── app.js                    # Entry Point
├── app.css                   # Globale Styles
├── App.vue                   # Root-Komponente
└── components/
    ├── ChatWindow.vue         # Haupt-Chat-Bereich
    ├── ConversationSidebar.vue # Konversationsliste (links)
    ├── MessageInput.vue       # Eingabefeld (unten)
    └── MessageList.vue        # Nachrichtenanzeige

src/                           # PHP/Symfony Backend
├── Controller/
│   └── ChatController.php    # Liefert die App-Shell aus
├── Security/
│   ├── ApiAuthenticationEntryPoint.php
│   └── TokenAuthenticator.php
└── Kernel.php

templates/
├── base.html.twig            # HTML-Shell mit Vite-Asset-Einbindung
└── chat/                     # Chat-spezifische Templates

public/
├── index.php                 # Symfony-Einstiegspunkt
└── build/                    # Kompilierte Vite-Assets (nach npm run build)
```

## Build-Prozess

Der Frontend-Code wird mit Vite kompiliert. Symfony bindet die fertigen Assets über das `pentatrion/vite-bundle` ein.

```bash
# Frontend-Abhängigkeiten installieren
npm install

# Vite Dev-Server starten (Hot Reload, läuft parallel zu Symfony)
npm run dev

# Frontend für Produktion bauen (Output: public/build/)
npm run build

# Symfony-Backend starten (Dev)
docker exec embernet-chat-webclient php bin/console server:start
# oder via docker-compose.dev.yaml
```

**Wichtig:** Im Dev-Modus müssen sowohl der Vite-Dev-Server (`npm run dev`) als auch der Symfony-Dev-Server laufen. Vite läuft standardmäßig auf Port 5173 (`--host` ist gesetzt, also auch im Container erreichbar).

## Vue-Komponenten-Übersicht

| Komponente | Aufgabe |
|---|---|
| `App.vue` | Root: hält globalen State, koordiniert Sidebar und Chat |
| `ConversationSidebar.vue` | Listet vergangene Konversationen, ermöglicht Wechsel |
| `ChatWindow.vue` | Haupt-Chat: zeigt Nachrichten, öffnet SSE-Verbindung zu embernet-hub |
| `MessageList.vue` | Rendert einzelne Nachrichten (Markdown, Rollen-Styling) |
| `MessageInput.vue` | Texteingabe, Absenden per Enter oder Button |

## Wichtige Konventionen

### API-Kommunikation
- Der Webclient kommuniziert **ausschließlich mit embernet-hub** (`POST /api/v1/chat`), nicht direkt mit der Core-API
- Antworten kommen als **Server-Sent Events (SSE)** zurück — `event: token` für Streaming-Tokens, `event: done` bei Abschluss
- Bearer Token wird als HTTP-Header mitgeschickt

### Frontend
- Neue UI-Features → neue Vue-Komponente unter `assets/components/`
- Kein separates State-Management (kein Vuex/Pinia) — State wird in `App.vue` oder den jeweiligen Komponenten gehalten
- Styling über Bootstrap-Klassen, komponentenspezifisches CSS als `<style scoped>` im SFC

### Backend
- Das PHP-Backend macht **keine eigene Business-Logik** — es liefert nur die Twig-Shell und die kompilierten Assets aus
- Neue API-Proxy-Endpunkte gehören in `src/Controller/`

## Umgebungsvariablen

| Variable | Beschreibung |
|---|---|
| `EMBERNET_API_TOKEN` | Bearer-Token für ausgehende Requests an embernet-hub |
| `EMBERNET_HUB_URL` | URL von embernet-hub (z.B. `http://embernet-hub/`) |
| `APP_ENV` | `dev` / `prod` |
| `APP_SECRET` | Symfony Secret |
