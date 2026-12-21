# embernet-water-level-sensor — CLAUDE.md

## Projektrolle

**embernet-water-level-sensor** ist ein physikalischer Sensor-Gateway, der auf einem Raspberry Pi läuft. Er liest Temperaturdaten von 1-Wire-Sensoren (DS18B20) und Wasserstandsdaten aus Hardware-Sensoren, speichert die Messungen lokal in einer MariaDB und stellt sie der `embernet-core-api` über eine REST-API zur Verfügung.

## Tech Stack

- **PHP 8.4** / **Symfony 8.0**
- **Doctrine ORM** / **MariaDB** — lokale Datenpersistenz
- **Symfony Scheduler** — periodische Sensor-Lesevorgänge
- Deployment als **Docker-Container auf Raspberry Pi**

## Hardware-Kontext

- **1-Wire Bus** (`/sys/bus/w1/devices/`) — DS18B20 Temperatursensoren
- Der Sensor-Device-Pfad muss als Read-only-Volume in den Container gemountet werden (z.B. `/sys/bus/w1/devices/28-0485b30a6461`)
- Der Container läuft direkt auf dem Raspberry Pi und hat Zugriff auf die Hardware

## Verzeichnisstruktur

```
src/
├── Command/
│   └── ReadTemperatureCommand.php   # Liest 1-Wire-Sensor via CLI
├── Controller/
│   ├── GetDataController.php        # GET /api/v1/zisterndata + GET /api/v1/tempdata + POST /api/v1/confirm
│   └── ReceiverController.php       # Empfang von Bestätigungen (legacy)
├── Entity/
│   ├── TempData.php                 # Temperatur-Messung
│   └── ZisternData.php              # Wasserstand-Messung
├── Repository/
│   ├── TempDataRepository.php
│   ├── TempsensorRepository.php
│   └── ZisternDataRepository.php
├── Security/
│   ├── ApiAuthenticationEntryPoint.php
│   └── TokenAuthenticator.php
├── Schedule.php                      # Scheduled Sensor-Lesevorgänge
└── Kernel.php
```

## REST API Endpunkte

Alle Routen erfordern `Authorization: Bearer <EMBERNET_API_TOKEN>`.

| Methode | Pfad | Beschreibung |
|---|---|---|
| `GET` | `/api/v1/tempdata` | Liefert bis zu 500 nicht-übertragene Temperaturmessungen (`is_transmitted = false`), absteigend nach `created_at` |
| `GET` | `/api/v1/zisterndata` | Liefert bis zu 500 nicht-übertragene Wasserstand-Messungen |
| `POST` | `/api/v1/confirm` | Markiert übertragene Datensätze als bestätigt (`is_transmitted = true`) |

### Datenformat — Temperatur (`GET /api/v1/tempdata`)

```json
{
  "status": "ok",
  "data": [
    {
      "id": 42,
      "created_at": "2025-03-15T10:30:00+00:00",
      "tempsensor": 21.375,
      "transmitted": false
    }
  ]
}
```

### Bestätigungs-Payload (`POST /api/v1/confirm`)

```json
{
  "type": "localTemp",
  "ids": [42, 43, 44]
}
```

- `type`: `"localTemp"` für Temperatur, `"zistern"` für Wasserstand
- `ids`: Array von Integer-IDs der übertragenen Datensätze
- Response: `{"status": "ok", "transmittedRows": 3}`

## Entities

### `TempData`
- `id` (int, auto-increment)
- `created_at` (DateTimeImmutable)
- `tempsensor` (DECIMAL 10,3) — Temperaturwert in °C
- `is_transmitted` (bool) — wurde der Datensatz bereits an die Core-API übertragen?

### `ZisternData`
- Analog zu `TempData`, enthält Wasserstandsmessungen

## Scheduler

`src/Schedule.php` — konfiguriert periodische `ReadTemperatureCommand`-Ausführungen. Anpassung des Intervalls hier vornehmen.

## Common Commands

```bash
# Temperatur manuell auslesen
docker exec embernet-water-level-sensor php bin/console embernet:sensor:read-temperature

# Migrations ausführen
docker exec embernet-water-level-sensor php bin/console doctrine:migrations:migrate

# Migration nach Entity-Änderung generieren
docker exec embernet-water-level-sensor php bin/console doctrine:migrations:diff

# Cache leeren
docker exec embernet-water-level-sensor php bin/console cache:clear

# Tests ausführen
docker exec embernet-water-level-sensor vendor/bin/phpunit
```

## Produktions-Start (Raspberry Pi)

```bash
docker run --rm --name zistern-receiver \
    -p 80:80 \
    --env-file /home/eurobertics/embernet-water-level-sensor/.env.local \
    -v /sys/bus/w1/devices/28-0485b30a6461:/sys/bus/w1/devices/28-0485b30a6461:ro \
    -v /home/eurobertics/embernet-water-level-sensor/data:/app/var/data:rw \
    ghcr.io/eurobertics/embernet-water-level-sensor
```

**Wichtig:** Der 1-Wire-Device-Pfad muss zum tatsächlichen Gerätepfad auf dem Raspberry Pi angepasst werden.

## Wichtige Konventionen

- `is_transmitted = false` bedeutet: Daten sind lokal gespeichert, aber noch nicht von der Core-API abgeholt und bestätigt worden
- Bestätigung erfolgt durch `POST /api/v1/confirm` mit den IDs der übertragenen Datensätze
- Maximal 500 Einträge pro Fetch-Aufruf (Limit im Repository)
- IDs in `confirm` werden auf `> 0`, max. 500 Einträge und in Chunks von 250 verarbeitet

## Umgebungsvariablen

| Variable | Beschreibung |
|---|---|
| `EMBERNET_API_TOKEN` | Bearer-Token für eingehende Core-API-Requests |
| `DATABASE_URL` | MariaDB DSN für lokale Datenpersistenz |
| `APP_ENV` | `dev` / `prod` |
| `APP_SECRET` | Symfony Secret |
