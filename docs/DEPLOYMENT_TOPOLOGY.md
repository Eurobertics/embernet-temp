# EmberNet Deployment- und Topologie-Karte

Stand: 2026-08-07

Dieses Dokument beschreibt die vereinbarte erste Produktions-Topologie im Home-LAN.
EmberNet wird bewusst schrittweise und ohne öffentlichen Internetzugriff aufgebaut.

## Port-Konvention

- Auf jedem Gerät beginnt EmberNet mit Host-Port `8080`.
- Weitere HTTP-Services auf demselben Gerät verwenden nach Priorität `8081`, `8082`, usw.
- Die Container lauschen intern weiterhin auf Port `80`.
- Host-Port `80` und `443` bleiben für einen späteren benutzerfreundlichen Einstieg frei.
- Ollama wird zunächst nicht im LAN veröffentlicht.

## Host-Konventionen

- Docker und Docker Compose werden auf den Geräten als Host-Benutzer `eurobertics`
  ohne `sudo` ausgeführt.
- Die internen Container-Prozesse behalten ihre im jeweiligen Image definierte
  Benutzer- und Rechteverteilung.
- Alle Deployment-Dateien liegen unter `/home/eurobertics/embernet/<service>/`.
- Service-Secrets liegen in `secrets/.env.local` und haben Dateirechte `0600`.
- Persistente Bind-Mount-Daten liegen, soweit benötigt, im jeweiligen `data/`-Verzeichnis.
- MariaDB und Ollama verwenden zunächst benannte Docker-Volumes.

Grundstruktur:

```text
/home/eurobertics/embernet/
└── <service>/
    ├── compose.yaml       # nur bei Compose-Services
    ├── secrets/
    │   └── .env.local
    └── data/              # nur bei benötigten Bind-Mounts
```

## Zielgeräte

### Sensor-Pi

| Eigenschaft | Wert |
|---|---|
| Hardware | Raspberry Pi 3 |
| DNS | `cisternreceiver.lan.embernet.de` |
| Service | `embernet-water-level-sensor` |
| Port-Mapping | `8080:80` |
| Persistenz | SQLite unter `/app/var/data` |
| Angeschlossene Hardware | Lokaler 1-Wire-Temperatursensor |

Der defekte Pico 2W für den Zisternen-Wasserstand wird später ersetzt und erneut angebunden.

Service-URL:

```text
http://cisternreceiver.lan.embernet.de:8080/
```

Sensor-Endpunkte für die Core-Konfiguration:

```text
http://cisternreceiver.lan.embernet.de:8080/api/v1/tempdata
http://cisternreceiver.lan.embernet.de:8080/api/v1/confirm
```

### Daten-Pi

| Eigenschaft | Wert |
|---|---|
| Hardware | Raspberry Pi 5, 8 GB RAM, wassergekühlt, ohne Display |
| DNS | `embernet-core.lan.embernet.de` |
| Service 1 | `embernet-core-api` auf `8080:80` |
| Service 2 | `embernet-auth` auf `8081:80` |
| Persistenz | Separate MariaDB-Volumes für Core und Auth |

Service-URLs:

```text
Core API: http://embernet-core.lan.embernet.de:8080/
Auth:     http://embernet-core.lan.embernet.de:8081/
```

Die Core API wird gemeinsam mit MariaDB, Scheduler, Sensorcheck-Worker und
Sensorfetch-Worker über ihren vorhandenen Produktions-Compose-Stack betrieben.
Auth verwendet seinen eigenen Produktions-Compose-Stack mit separater MariaDB.

### KI- und Display-Pi

| Eigenschaft | Wert |
|---|---|
| Hardware | Raspberry Pi 5, 8 GB RAM, wassergekühlt, 4,1-Zoll-Touchdisplay |
| DNS | `embernet-hub.lan.embernet.de` |
| Service 1 | `embernet-hub` auf `8080:80` |
| Service 2 | `embernet-ai` ohne veröffentlichten HTTP-Port |
| Lokale KI | Ollama im AI-Container, Modelle in persistentem Volume |
| Display | `embernet-hub-display` als systemd-verwalteter Framebuffer-Container |

Hub-URL:

```text
http://embernet-hub.lan.embernet.de:8080/
```

Hub und AI greifen über das LAN auf die Core API zu:

```env
EMBERNET_CORE_API_URL=http://embernet-core.lan.embernet.de:8080
```

AI und Hub verwenden das gemeinsame Docker-Netz `embernet-ai`, damit Ollama intern
erreichbar bleibt und Port `11434` nicht im LAN geöffnet werden muss. Der Display-
Container wird durch `embernet-hub-display.service` verwaltet und greift über das LAN
auf Core zu.

### Späterer Chat-Pi

Der Raspberry Pi mit 10-Zoll-Display ist noch nicht zusammengebaut und gehört nicht
zum ersten Deployment. Dort soll später `embernet-chat-webclient` auf Host-Port `8080`
laufen.

Vorgesehene Konfiguration:

```env
EMBERNET_CORE_API_URL=http://embernet-core.lan.embernet.de:8080
EMBERNET_AUTH_URL=http://embernet-core.lan.embernet.de:8081
EMBERNET_HUB_API_URL=http://embernet-hub.lan.embernet.de:8080
```

## Datenfluss

```text
cisternreceiver.lan.embernet.de:8080
        │
        │ Sensordaten und Bestätigung
        ▼
embernet-core.lan.embernet.de:8080
        ├── Core-MariaDB
        ├── Scheduler und Messenger-Worker
        └── Analyse- und Konversationsdaten
                 ▲
                 │ Analyse-Polling und Ergebnisse
                 │
embernet-hub.lan.embernet.de
        ├── AI + Ollama
        └── Hub :8080 ──► OpenAI

embernet-core.lan.embernet.de:8081
        └── Auth + separate MariaDB
```

## DNS-Hinweis

Der verbindliche LAN-Suffix ist `lan.embernet.de`. Hostnamen und Portbelegung bleiben
unverändert. Bei einer künftigen DNS-Änderung müssen sowohl die Env-Dateien als auch
die in Core gespeicherten Abruf- und Bestätigungs-URLs der Sensoren angepasst werden.

Vor dem Deployment muss die DNS-Auflösung sowohl auf den Hosts als auch aus den
Docker-Containern geprüft werden.

## Wichtig: Env-Änderungen in laufenden Containern

Ein `docker restart <container>` liest eine mit `--env-file` angegebene Datei **nicht**
erneut ein. Docker speichert die daraus erzeugte Umgebung beim Erstellen des Containers.
Nach einer Env-Änderung muss der Container deshalb neu erstellt werden.

Für Compose-Services:

```bash
cd /home/eurobertics/embernet/<service>
docker compose up -d --force-recreate <service>
```

Für direkt mit `docker run --env-file ...` gestartete Services wie Hub und AI muss der
alte Container gestoppt und mit denselben Optionen neu erstellt werden. Dabei vor allem
Port-Mappings, Docker-Netz, Restart-Policy, Devices und Volumes beibehalten. Das
`ollama_models`-Volume darf beim Neuerstellen des AI-Containers nicht entfernt werden.

Die wirksame Konfiguration kann anschließend ohne Ausgabe anderer Secrets geprüft werden:

```bash
docker inspect --format '{{range .Config.Env}}{{println .}}{{end}}' <container> \
    | sed -n 's/^EMBERNET_CORE_API_URL=//p'
```

### Sonderfall Hub-Display

Das Display wird nicht direkt aus
`/home/eurobertics/embernet/embernet-hub-display/secrets/.env.local` gestartet. Die
systemd-Unit `embernet-hub-display.service` verwendet stattdessen:

```text
/etc/embernet/embernet-hub-display.env
```

Die relevante Einstellung muss daher in dieser Datei geändert und der Dienst danach
neu gestartet werden:

```bash
sudo systemctl restart embernet-hub-display.service
systemctl is-active embernet-hub-display.service
```

Ein manuelles Stoppen oder Ersetzen des Display-Containers ist nicht dauerhaft: systemd
erstellt ihn aufgrund von `Restart=always` wieder anhand seiner eigenen Env-Datei.

### Core-Start nach MariaDB

Wenn Core und MariaDB gleichzeitig starten, kann die Core-Initialisierung zu früh auf
MariaDB zugreifen. Typische Symptome sind ein `unhealthy` API-Container, HTTP `502` und
`SQLSTATE[HY000] [2002] Connection refused` im Log, obwohl MariaDB kurze Zeit später
gesund ist. Sobald MariaDB `healthy` ist, Core gezielt neu starten und prüfen:

```bash
cd /home/eurobertics/embernet/embernet-core-api
docker compose restart core_api
curl -f http://embernet-core.lan.embernet.de:8080/health
```

Danach auch Scheduler sowie `worker_sensorcheck` und `worker_sensorfetch` kontrollieren.

## Vorgesehene Deployment-Reihenfolge

1. Geräte, Betriebssystem, Architektur, Docker und Erreichbarkeit prüfen.
2. DNS-Auflösung und belegte Ports prüfen.
3. Verzeichnisse, Volumes und `.env.local`-Dateien vorbereiten.
4. Sensor-Pi installieren und lokalen Temperaturabruf prüfen.
5. Core und Auth auf dem Daten-Pi installieren.
6. Sensor in Core registrieren und den Sensor-Datenfluss prüfen.
7. AI und Hub auf dem KI-/Display-Pi installieren.
8. AI-Analyse und Hub-Kommunikation prüfen.

## Container Registry

Die Images werden privat unter `ghcr.io/eurobertics/` veröffentlicht. Für jedes Image
existieren ein beweglicher `latest`-Tag und ein Git-Commit-SHA als eindeutiger
Rollback-Tag. Die Images sind für `linux/amd64` und `linux/arm64` gebaut.
