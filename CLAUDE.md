# EmberNet — CLAUDE.md (Projektebene)

Diese Datei gibt Claude Code einen übergeordneten Überblick über das gesamte EmberNet-Projekt. Jeder Service hat zusätzlich eine eigene `CLAUDE.md` mit serviceinternen Details.

## Was ist EmberNet?

EmberNet ist ein verteiltes, KI-gestütztes, event-driven System zum Erfassen, Transportieren und Verstehen physikalischer Umweltdaten (IoT-Sensoren). Die Architektur besteht aus mehreren unabhängigen Symfony-Services, die über REST-APIs miteinander kommunizieren.

## Services im Überblick

| Service | Technologie | Rolle |
|---|---|---|
| `embernet-core-api` | PHP 8.4 / Symfony 8.0 / MariaDB | Zentrales Backend: Sensordaten-Verwaltung, Async-Pipeline, AI-State-Tracking, MasterAI-Konversationen |
| `embernet-hub` | PHP 8.4 / Symfony 8.0 / Nginx | Gateway zur OpenAI API: empfängt Chat-Anfragen, reichert sie mit Kontext an, streamt SSE-Antworten |
| `embernet-ai` | PHP 8.4 / Symfony 8.0 / Scheduler | Autonomer KI-Worker: holt Sensordatenpunkte, analysiert sie mit einem AI-Backend, schreibt Ergebnisse zurück |
| `embernet-chat-webclient` | PHP 8.4 / Symfony 8.0 + Vue 3.5 / Vite | Web-Frontend: Chat-UI für den Benutzer, kommuniziert mit embernet-hub via SSE |
| `embernet-water-level-sensor` | PHP 8.4 / Symfony 8.0 / MariaDB | Physikalischer Sensor-Gateway auf Raspberry Pi: liest 1-Wire-Temperatursensoren, exponiert REST-API |
| `embernet-auth` | PHP 8.4 / Symfony 8.0 / MariaDB | Authentifizierungs-Service: JWT-Ausstellung, Token-Rotation, User-Verwaltung via CLI |

## Datenpipeline

```
[Raspberry Pi / Sensor]
  embernet-water-level-sensor
        ↕ REST (Bearer Auth)
  embernet-core-api   ←→  [MariaDB]
        ↓ Async Messenger (Doctrine Queue)
  SensorCheck → SensorFetch → RawSensorData + SensorDataPoint
        ↓ Polling
  embernet-ai  →  (AI-Backend: OpenAI / Ollama)
        ↓ POST /analysis-results
  embernet-core-api  (AiAnalysisResult gespeichert)

[Benutzer]
  embernet-chat-webclient (Vue 3 SPA)
        ↓ POST /api/v1/chat + SSE
  embernet-hub
        ↓ Core-API: Kontext / Konversationen / Nachrichten
        ↓ OpenAI Responses API (SSE)
  embernet-hub → SSE-Stream → Browser
```

## Gemeinsame Konventionen (alle Services)

- **PHP 8.4**, **Symfony 8.0** in allen Backend-Services
- **Bearer Token Auth** (`Authorization: Bearer <EMBERNET_API_TOKEN>`) auf allen `/api/v1/` Routen
- Alle Symfony CLI-Kommandos beginnen mit `embernet:*`
- PHP läuft **nicht** auf dem Host — alle PHP-Befehle laufen via `docker exec` in den jeweiligen Container
- Secrets und Umgebungsvariablen werden in `.env.local` gespeichert (nicht ins Git), als Vorlage dient `.env.local.dist`

## Startup-Befehle (Produktion)

```bash
# embernet-water-level-sensor (Raspberry Pi)
docker run --rm --name zistern-receiver \
    -p 80:80 \
    --env-file /home/eurobertics/embernet-water-level-sensor/.env.local \
    -v /sys/bus/w1/devices/28-0485b30a6461:/sys/bus/w1/devices/28-0485b30a6461:ro \
    -v /home/eurobertics/embernet-water-level-sensor/data:/app/var/data:rw \
    ghcr.io/eurobertics/embernet-water-level-sensor

# embernet-core-api
docker compose -f docker-compose.yaml.prod up -d

# embernet-ai
docker run -d \
    --name embernet-ai \
    --env-file /home/eurobertics/ai/.env.local \
    -v ollama_models:/root/.ollama \
    ghcr.io/eurobertics/embernet-ai:latest
```

## Development-Setup

- Alle Services haben `Dockerfile.dev` und `docker-compose.dev.yaml`
- Das Dev-Verzeichnis enthält ein `bin/build_dev.sh` zum Bauen aller Dev-Images
- Die `.env.dev`-Datei im Stammverzeichnis enthält projektweite Dev-Variablen

## Sensor anlegen (embernet-core-api)

```bash
# Syntax:
docker exec embernet-core-api php bin/console embernet:sensors:upsert \
    <name> <identifier> <endpoint_url> <auth_token> <interval_seconds> \
    [confirm_url] [sensor_type] [analysis_interval_seconds] [uuid]

# Beispiel echter Sensor (Temperatur am RPI):
docker exec -it embernet-core-api php bin/console embernet:sensors:upsert \
    MinerRoomTempSensor miner-temp-1 \
    http://rpi1.fritz.box/api/v1/tempdata <auth_token> 600 \
    http://rpi1.fritz.box/api/v1/confirm Temperature 1800
```

## Container-Registry

Images werden in der GitHub Container Registry veröffentlicht: `ghcr.io/eurobertics/<service-name>`.

## Wichtige Dateien (Root)

| Datei | Zweck |
|---|---|
| `.env.dev` | Projektweite Dev-Umgebungsvariablen |
| `.editorconfig` | Editor-Konfiguration (gilt projektübergreifend) |
| `.gitattributes` | Git-Attribut-Konfiguration |
| `bin/build_dev.sh` | Baut alle Dev-Container |
| `docs/` | Architektur-Diagramme, Konzeptdokumente |
