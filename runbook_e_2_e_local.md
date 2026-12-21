# EmberNet Local E2E Runbook

Ziel dieses Runbooks ist ein lokaler End-to-End-Test der EmberNet-Entwicklungsumgebung.

Codex soll dieses Runbook als operative Anleitung verwenden, um die lokale Testumgebung temporär zu starten, zu beobachten und am Ende einen Statusbericht zu liefern.

## Rolle von Codex

Codex agiert in diesem Lauf als Test-Operator.

Codex darf:

- Projektstruktur lesen
- `README.md` und `CLAUDE.md` Dateien auswerten
- Container starten
- Entwicklungsserver innerhalb der Container starten
- Logs lesen und beobachten
- Healthchecks durchführen
- Fehler analysieren
- Statusberichte erstellen

Codex darf nicht ohne ausdrückliche Freigabe:

- Code ändern
- Dateien löschen
- Datenbanken zurücksetzen
- Volumes löschen
- Migrationen ausführen, wenn dadurch Daten verändert werden könnten
- Secrets ausgeben
- destruktive Docker-Kommandos ausführen, z. B. `docker system prune`, `docker volume rm`, `docker compose down -v`

## Projektstruktur

Alle Services liegen unter:

```bash
./apps
```

Aktuelle Services:

```text
apps/embernet-core-api
apps/embernet-hub
apps/embernet-ai
apps/embernet-auth
apps/embernet-chat-webclient
apps/embernet-water-level-sensor
```

Jeder Service besitzt ein eigenes Dev-Startscript:

```bash
./apps/<service>/bin/dev.sh
```

## Grundprinzip

Für jeden Backend-Service gilt:

1. Container über das jeweilige `bin/dev.sh` starten.
2. Danach innerhalb des Service-Containers den PHP Built-in-Webserver starten:

```bash
php -S 0.0.0.0:80 -t public/
```

Ausnahme:

```text
embernet-chat-webclient
```

Hier muss zusätzlich bzw. stattdessen der Vue-Dev-Server gestartet werden:

```bash
npm install
npm run dev
```

`npm install` ist nur notwendig, wenn `node_modules` fehlt oder Abhängigkeiten geändert wurden.

## Vorbereitende Prüfung

Codex soll vor dem Start prüfen:

```bash
pwd
ls -la
ls -la apps
```

Danach sollen die vorhandenen Dokumentationen gelesen werden:

```bash
cat README.md
cat CLAUDE.md
find apps -maxdepth 2 -name CLAUDE.md -print
```

Für jeden Service soll Codex die jeweilige `CLAUDE.md` lesen, sofern vorhanden.

## Dependency-Prüfung bei frischem Checkout

Bei einem frischen Testlauf können PHP- und Node-Abhängigkeiten fehlen.

Codex darf Abhängigkeiten installieren, wenn die entsprechenden Lockfiles vorhanden sind und keine destruktiven Änderungen nötig sind.

Codex soll vor dem Start pro Service prüfen:

```bash
ls -la apps/<service>
```

### PHP/Symfony Services

Für PHP/Symfony-Services soll Codex prüfen, ob ein `composer.json` existiert und ob `vendor/` fehlt:

```bash
test -f composer.json && test ! -d vendor && echo "composer install required"
```

Falls `vendor/` fehlt, darf Codex ausführen:

```bash
composer install
```

Bevorzugt soll `composer install` innerhalb des jeweiligen Service-Containers ausgeführt werden, damit PHP-Version und Extensions zur Containerumgebung passen.

Beispielmuster:

```bash
docker exec <container-name> sh -lc 'cd /app && [ -d vendor ] || composer install'
```

Falls das Arbeitsverzeichnis nicht `/app` ist, soll Codex es zuerst ermitteln.

Codex darf ohne Rückfrage nicht ausführen:

```bash
composer update
composer remove
composer require
rm -rf vendor
```

### Node/Vue Service

Für `embernet-chat-webclient` soll Codex prüfen, ob `package.json` existiert und ob `node_modules/` fehlt:

```bash
test -f package.json && test ! -d node_modules && echo "npm install required"
```

Falls `node_modules/` fehlt, darf Codex ausführen:

```bash
npm install
```

Bevorzugt ebenfalls innerhalb des passenden Containers.

Codex darf ohne Rückfrage nicht ausführen:

```bash
npm update
npm audit fix
npm audit fix --force
rm -rf node_modules
```

Falls `package-lock.json` vorhanden ist, darf Codex alternativ `npm ci` vorschlagen, soll aber nicht eigenmächtig von `npm install` auf `npm ci` wechseln, sofern das Runbook oder der Service nicht ausdrücklich darauf verweist.

### Dependency-Statusbericht

Nach der Prüfung soll Codex kurz berichten:

```text
Service                    composer/vendor       npm/node_modules
embernet-core-api           ok/installed/missing  n/a
embernet-auth               ok/installed/missing  n/a
embernet-ai                 ok/installed/missing  n/a
embernet-hub                ok/installed/missing  n/a
embernet-water-level-sensor ok/installed/missing  n/a
embernet-chat-webclient     ok/installed/missing  ok/installed/missing
```

## Datenbank-Initialisierung und Migrationen

Bei einem frischen lokalen Testlauf werden die Datenbanktabellen nicht automatisch durch `bin/dev.sh` erstellt.

Verifiziert für den aktuellen Stand:

- `embernet-core-api` nutzt Doctrine ORM und Doctrine Migrations.
- `embernet-auth` nutzt Doctrine ORM und Doctrine Migrations.
- `embernet-water-level-sensor` nutzt Doctrine ORM und Doctrine Migrations mit SQLite.
- `embernet-core-api` und `embernet-auth` besitzen eigene MariaDB-Container.
- `embernet-water-level-sensor` nutzt die SQLite-Datei `var/data/data.db`.
- In den jeweiligen `docker/entrypoint.sh` Dateien ist zwar `doctrine:migrations:migrate --no-interaction` vorgesehen.
- Im Dev-Betrieb wird dieser Entry-Point aber nicht als Initialisierungspfad genutzt, weil `docker-compose.dev.yaml` den Container mit einem eigenen `command: ... sleep infinity` startet.

Daher muss Codex nach dem Containerstart und nach `composer install` prüfen, ob Migrationen notwendig sind.

### Betroffene Services

```text
embernet-core-api
embernet-auth
embernet-water-level-sensor
```

### Reihenfolge

Für diese Services gilt:

1. Container starten.
2. Sicherstellen, dass `vendor/` vorhanden ist bzw. `composer install` ausgeführt wurde.
3. Datenbankverbindung prüfen.
4. Migrationen prüfen.
5. Migrationen ausführen, wenn nötig und ausdrücklich durch dieses Runbook erlaubt.
6. Danach erst Webserver, Consumer und Scheduler starten.

### Datenbankverbindung prüfen

Die DB-Verbindung soll über den Migrationsstatus geprüft werden, weil `doctrine:query:sql`
in den aktuellen Dev-Containern nicht verfügbar ist.

```bash
php bin/console doctrine:migrations:status --no-interaction
```

Falls der Befehl erfolgreich läuft, gilt die Datenbank als erreichbar. Falls er mit einem
Verbindungsfehler scheitert, soll Codex stoppen und den Fehler melden.

### Migrationsstatus prüfen

Codex soll vor dem Ausführen der Migrationen den Status prüfen:

```bash
php bin/console doctrine:migrations:status --no-interaction
```

Beispielmuster:

```bash
docker exec <container-name> sh -lc 'cd /app && php bin/console doctrine:migrations:status --no-interaction'
```

### Besonderheit: SQLite im Water-Level-Sensor

`embernet-water-level-sensor` nutzt SQLite:

```text
sqlite:///%kernel.project_dir%/var/data/data.db
```

Die SQLite-Datenbankdatei wird normalerweise automatisch erzeugt, sobald Doctrine Migrationen ausgeführt werden.

Codex soll vor der Migration prüfen:

```bash
ls -la var/data
```

Falls `var/data/data.db` fehlt, ist das im frischen Dev-Setup erwartbar und kein Fehler.

Migrationen sollen danach normal ausgeführt werden.

Codex darf ohne ausdrückliche Freigabe nicht:

```bash
rm -f var/data/data.db
```

### Migrationen ausführen

Codex darf für den lokalen E2E-Test Migrationen ausführen:

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

Beispielmuster:

```bash
docker exec <container-name> sh -lc 'cd /app && php bin/console doctrine:migrations:migrate --no-interaction'
```

Diese Erlaubnis gilt nur für:

```text
embernet-core-api
embernet-auth
embernet-water-level-sensor
```

und nur im lokalen Dev-/E2E-Testkontext.

### Nicht erlaubt ohne ausdrückliche Freigabe

Codex darf ohne ausdrückliche Freigabe nicht ausführen:

```bash
php bin/console doctrine:database:drop
php bin/console doctrine:schema:drop
php bin/console doctrine:schema:update --force
php bin/console doctrine:migrations:migrate first
php bin/console doctrine:migrations:rollup
php bin/console doctrine:migrations:sync-metadata-storage
rm -rf var
```

`doctrine:database:create` soll Codex nur vorschlagen und nicht eigenmächtig ausführen, falls die Datenbank nicht existiert. Im aktuellen Dev-Setup wird die Datenbank normalerweise durch den MariaDB-Container über `MARIADB_DATABASE` erstellt.

### Migrationsbericht

Nach der Prüfung soll Codex berichten:

```text
Service                        DB reachable   Migrations status       Action
embernet-core-api               yes/no         up-to-date/pending      none/migrated/blocked
embernet-auth                   yes/no         up-to-date/pending      none/migrated/blocked
embernet-water-level-sensor     yes/no         up-to-date/pending      none/migrated/blocked
```

Falls Migrationen fehlschlagen, soll Codex stoppen und nach diesem Muster melden:

```text
Service: <service>
Problem: Migration fehlgeschlagen
Beleg: <relevanter Logauszug, keine Secrets>
Vermutung: <wahrscheinliche Ursache>
Nächster sicherer Schritt: <Diagnosekommando oder Rückfrage>
```

## Startreihenfolge

Empfohlene Startreihenfolge:

1. `embernet-core-api`
2. `embernet-auth`
3. `embernet-ai`
4. `embernet-hub`
5. `embernet-water-level-sensor`
6. `embernet-chat-webclient`

Begründung:

- Core API ist das zentrale Backend.
- Auth wird von anderen Diensten potentiell benötigt.
- AI benötigt Zugriff auf Core API und ggf. lokale/remote AI-Backends.
- Hub spricht mit Core API, Auth und AI.
- Sensor-Gateway liefert Daten an Core API.
- Webclient ist die Benutzeroberfläche und wird zuletzt gestartet.

## Service-Übersicht für den lokalen Dev-Lauf

Diese Tabelle ist die operative Kurzreferenz. Falls Prosa und Tabelle voneinander
abweichen, soll Codex die konkreten Dateien im Repository prüfen und die Abweichung
melden, statt zu raten.

```text
Service                    Container                     Workdir                         Host-Port(s)       Init                         Runtime
embernet-core-api           embernet-core-api              /embernet-core-api              8000->80           composer, migrations          php -S, sensorcheck, sensorfetch
embernet-auth               embernet-auth                  /embernet-auth                  8001->80           composer, migrations          php -S
embernet-ai                 embernet-ai                    /embernet-ai                    none               composer                     php -S, scheduler_default
embernet-hub                embernet-hub                   /embernet-hub                   none               composer                     php -S, scheduler_proactive
embernet-water-level-sensor embernet-water-level-sensor    /embernet-water-level-sensor    none               composer, SQLite migrations   php -S, scheduler_default
embernet-chat-webclient     embernet-chat-webclient        /embernet-chat-webclient        8080->80, 5173      composer, npm install         php -S, npm run dev
```

Known internal service names in the `embernet-dev` network:

```text
embernet-core-api
embernet-auth
embernet-ai
embernet-hub
embernet-water-level-sensor
embernet-chat-webclient
```

Dev URLs in `.env.dev` files should use these container names unless an explicit
network alias exists.

## Container starten

Für jeden Service:

```bash
cd apps/<service>
./bin/dev.sh
cd ../..
```

Codex soll nach jedem Start prüfen:

```bash
docker ps
```

Falls ein Container nicht startet, soll Codex:

1. nicht improvisieren,
2. die letzten Logs lesen,
3. die Ursache knapp zusammenfassen,
4. auf weitere Anweisung warten.

Beispiel:

```bash
docker logs --tail=100 <container-name>
```

## Webserver in Backend-Containern starten

Für diese Services soll innerhalb des jeweiligen Containers der PHP-Webserver gestartet werden:

```text
embernet-core-api
embernet-hub
embernet-ai
embernet-auth
embernet-water-level-sensor
```

Befehl innerhalb des Containers:

```bash
php -S 0.0.0.0:80 -t public/
```

Codex soll zuerst die passenden Container-Namen ermitteln:

```bash
docker ps --format "table {{.Names}}\t{{.Image}}\t{{.Ports}}"
```

Dann pro Container eine geeignete Shell öffnen bzw. den Prozess im Hintergrund starten.

Beispielmuster:

```bash
docker exec -d <container-name> sh -lc 'cd /app && php -S 0.0.0.0:80 -t public/'
```

Falls das Arbeitsverzeichnis im Container nicht `/app` ist, soll Codex es anhand der Container-Struktur prüfen:

```bash
docker exec <container-name> pwd
docker exec <container-name> ls -la
docker exec <container-name> find / -maxdepth 3 -name public -type d 2>/dev/null
```

## Consumer und Scheduler starten

Neben den HTTP-Webservern müssen für einen echten End-to-End-Test auch die asynchronen Laufzeitprozesse gestartet werden.

Codex soll dafür zuerst die Messenger- und Scheduler-Konfigurationen prüfen:

```bash
find apps -path '*/config/packages/messenger.yaml' -print
find apps -path '*/src/Schedule.php' -print
find apps -path '*/src/Scheduler/*.php' -print
find apps -path '*/src/Command/*.php' -print
```

Danach soll Codex die konkreten Commands und Transport-Namen aus den jeweiligen Dateien ableiten, statt blind zu raten.

### Bekannte Prozesse im aktuellen Stand

#### embernet-core-api

Core API nutzt Symfony Messenger mit diesen Queues:

```text
sensorcheck
sensorfetch
failed
```

Für den E2E-Test sollen mindestens diese Consumer laufen:

```bash
php bin/console messenger:consume sensorcheck -vv
php bin/console messenger:consume sensorfetch -vv
```

Beispielmuster:

```bash
docker exec -d <core-api-container-name> sh -lc 'cd /app && php bin/console messenger:consume sensorcheck -vv'
docker exec -d <core-api-container-name> sh -lc 'cd /app && php bin/console messenger:consume sensorfetch -vv'
```

Optional kann die Failed Queue geprüft, aber nicht dauerhaft konsumiert werden:

```bash
php bin/console messenger:failed:show
```

Core API enthält außerdem den Command:

```bash
php bin/console embernet:sensors:startcheck
```

Dieser Command kann für einen initialen manuellen Sensor-Check genutzt werden, ersetzt aber nicht zwingend die laufenden Messenger-Consumer.

#### embernet-hub

Hub nutzt einen Symfony Scheduler mit eigenem Schedule-Namen:

```text
proactive
```

Der Scheduler erzeugt proaktive Tasks über:

```text
scheduler_proactive
```

Für den E2E-Test soll dieser Consumer laufen:

```bash
php bin/console messenger:consume scheduler_proactive -vv
```

Beispielmuster:

```bash
docker exec -d <hub-container-name> sh -lc 'cd /app && php bin/console messenger:consume scheduler_proactive -vv'
```

Dieser Prozess ist wichtig für proaktive EmberNet-Aufgaben, z. B. geplante Tasks aus der Core API.

#### embernet-ai

AI enthält einen Symfony Scheduler, der alle 30 Minuten den Analyse-Command ausführt:

```bash
php bin/console embernet:run-analysis
```

Codex soll prüfen, welcher Scheduler-Transport in dieser Symfony-Version verfügbar ist. Falls kein eigener Transport-Name konfiguriert ist, ist der übliche Startpunkt:

```bash
php bin/console messenger:consume scheduler_default -vv
```

Falls `scheduler_default` nicht existiert, soll Codex nicht improvisieren, sondern zuerst prüfen:

```bash
php bin/console debug:messenger
php bin/console debug:container scheduler
php bin/console list | grep -E 'scheduler|messenger|embernet'
```

Für einen manuellen E2E-Test kann zusätzlich eine Analyse direkt ausgelöst werden:

```bash
php bin/console embernet:run-analysis
```

Das ist für den Test oft sinnvoller als 30 Minuten auf den Scheduler zu warten.

Vor dem Start des AI-Schedulers soll Codex die Core-API-URL prüfen, weil veraltete
Dev-Containernamen sonst zu DNS-Fehlern führen.

Erwarteter interner Host im aktuellen Dev-Netz:

```text
http://embernet-core-api/
```

Prüfkommandos:

```bash
docker exec <ai-container-name> sh -lc 'cd /embernet-ai && php -r "echo getenv(\"EMBERNET_CORE_API_URL\") ?: \"<missing>\", PHP_EOL;"'
docker exec <ai-container-name> sh -lc 'getent hosts embernet-core-api || true'
```

Falls `EMBERNET_CORE_API_URL` auf einen alten Host wie `core-api-devcontainer` zeigt
oder `embernet-core-api` im Container nicht auflösbar ist, soll Codex den AI-Scheduler
nicht starten, sondern den Fehler melden. Codex darf `.env` Dateien nicht eigenmächtig
ändern.

#### embernet-water-level-sensor

Der Sensor-Service enthält einen periodischen Task:

```bash
php bin/console app:temperature:read
```

Der Task ist aktuell als Symfony Periodic Task alle 5 Minuten registriert.

Codex soll prüfen, ob ein Scheduler-Transport verfügbar ist. Falls kein eigener Transport-Name konfiguriert ist, ist der übliche Startpunkt:

```bash
php bin/console messenger:consume scheduler_default -vv
```

Falls `scheduler_default` nicht existiert, soll Codex zuerst prüfen:

```bash
php bin/console debug:messenger
php bin/console debug:container scheduler
php bin/console list | grep -E 'scheduler|messenger|temperature|sensor'
```

Für lokale Tests kann der Sensor-Read auch manuell ausgelöst werden:

```bash
php bin/console app:temperature:read
```

Im Dev-/Test-Environment verwendet der Service Mock-Temperaturen, sofern entsprechend implementiert.

#### embernet-auth

Auth enthält Wartungscommands, aber keinen dauerhaft zwingenden Consumer für den normalen E2E-Test.

Bekannter Cleanup-Command:

```bash
php bin/console embernet:auth:cleanup
```

Dieser sollte im lokalen E2E-Test nur manuell ausgeführt werden, wenn Token-Cleanup explizit getestet werden soll.

### Prozessstart im Hintergrund

Für alle Consumer/Scheduler gilt:

- im passenden Container starten
- im Projektverzeichnis starten
- im Hintergrund laufen lassen
- Logs separat prüfbar halten

Beispielmuster:

```bash
docker exec -d <container-name> sh -lc 'cd /app && php bin/console messenger:consume <transport> -vv'
```

Codex soll nach dem Start prüfen, ob Prozesse laufen:

```bash
docker exec <container-name> sh -lc 'ps aux | grep -E "messenger:consume|php -S|npm run dev" | grep -v grep'
```

Einige Dev-Images enthalten kein `ps`. Falls `ps` fehlt, soll Codex die beim Start
angelegten Logdateien prüfen. Empfohlenes Logschema:

```bash
/tmp/php-server.log
/tmp/npm-dev.log
/tmp/consumer-<transport>.log
```

Beispiel:

```bash
docker exec <container-name> sh -lc 'tail -40 /tmp/php-server.log 2>/dev/null; tail -40 /tmp/consumer-scheduler-default.log 2>/dev/null'
```

### Laufzeitprozess-Übersicht

Am Ende des Starts soll Codex eine Übersicht erzeugen:

```text
Service                    HTTP/Webserver      Consumer/Scheduler
embernet-core-api           yes                 sensorcheck, sensorfetch
embernet-auth               yes                 none required
embernet-ai                 yes                 scheduler_default oder manueller run-analysis
embernet-hub                yes                 scheduler_proactive
embernet-water-level-sensor yes                 scheduler_default oder manueller temperature-read
embernet-chat-webclient     npm run dev          none required
```

## Webclient starten

Für den Webclient:

```bash
cd apps/embernet-chat-webclient
./bin/dev.sh
```

Danach im passenden Container prüfen, ob `node_modules` vorhanden ist.

Falls nicht vorhanden:

```bash
npm install
```

Danach:

```bash
php -S 0.0.0.0:80 -t public/
npm run dev
```

Beispielmuster:

```bash
docker exec -d <webclient-container-name> sh -lc 'cd /app && php -S 0.0.0.0:80 -t public/ >/tmp/php-server.log 2>&1'
docker exec -d <webclient-container-name> sh -lc 'cd /app && [ -d node_modules ] || npm install; npm run dev >/tmp/npm-dev.log 2>&1'
```

Falls das Arbeitsverzeichnis nicht `/app` ist, soll Codex es analog zu den Backend-Containern ermitteln.

## Healthchecks und Statusprüfung

Nach dem Start soll Codex folgende Informationen sammeln:

```bash
docker ps --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}"
```

Zusätzlich soll Codex bekannte HTTP-Endpunkte testen, sofern sie aus `README.md`, `CLAUDE.md`, Routing oder Docker-Port-Mappings ersichtlich sind.

Beispielmuster:

```bash
curl -i http://localhost:<port>/
curl -i http://localhost:<port>/health
```

Wenn kein Health-Endpunkt existiert, reicht ein Root-Request oder ein dokumentierter API-Endpunkt.

## Log-Monitoring während des manuellen Tests

Während Bernd manuell testet, soll Codex Logs beobachten.

Codex soll keine dauerhaft blockierende Aktion starten, die weitere Analyse verhindert. Falls `docker logs -f` verwendet wird, dann gezielt und abbrechbar.

Empfohlene Kommandos:

```bash
docker logs --tail=100 <container-name>
docker logs --since=5m <container-name>
```

Bei Fehlern soll Codex melden:

- Service
- Zeitpunkt, falls erkennbar
- Fehlermeldung
- vermutete Ursache
- mögliche nächste Prüfung

Codex soll nicht sofort Code ändern.

## Wichtige Fehlerklassen

Codex soll besonders achten auf:

- Container startet nicht
- PHP-Webserver bindet Port nicht
- Port bereits belegt
- falsches Arbeitsverzeichnis im Container
- fehlende Composer-Abhängigkeiten
- fehlende Node-Abhängigkeiten
- fehlende `.env` Werte
- Core API nicht erreichbar
- Auth nicht erreichbar
- Hub kann OpenAI API nicht erreichen
- AI kann Ollama nicht erreichen
- CORS-Probleme zwischen Webclient und Hub/Core
- HTTP 401/403 durch Auth-Konfiguration
- HTTP 500 in Symfony
- Messenger/Worker-Probleme
- Datenbankverbindungsfehler

## Verhalten bei Fehlern

Bei einem Fehler soll Codex nach diesem Muster antworten:

```text
Service: <service>
Problem: <kurze Beschreibung>
Beleg: <relevanter Logauszug, keine Secrets>
Vermutung: <wahrscheinliche Ursache>
Nächster sicherer Schritt: <Diagnosekommando oder Rückfrage>
```

Codex soll keine Secrets aus Logs wiedergeben.

## Abschlussbericht

Am Ende des Testlaufs soll Codex eine Zusammenfassung erstellen:

```text
# EmberNet Local E2E Test Report

## Gestartete Services
- ...

## Erreichbare URLs / Ports
- ...

## Erfolgreiche Prüfungen
- ...

## Fehler
- ...

## Warnungen
- ...

## Offene Punkte
- ...

## Empfehlungen für den nächsten Lauf
- ...
```

## Beispielprompt für Codex

```text
Du bist für diesen Lauf mein EmberNet-Test-Operator.

Arbeite strikt nach docs/RUNBOOK-e2e-local.md.

Ziel:
Starte die lokale EmberNet-Entwicklungsumgebung für einen manuellen End-to-End-Test.

Regeln:
- Lies zuerst README.md, CLAUDE.md und alle apps/*/CLAUDE.md Dateien.
- Starte Container über apps/<service>/bin/dev.sh.
- Starte danach in den Backend-Containern den PHP-Webserver mit: php -S 0.0.0.0:80 -t public/
- Starte beim Webclient npm install nur falls nötig und danach npm run dev.
- Ändere keinen Code.
- Lösche nichts.
- Führe keine destruktiven Docker-Kommandos aus.
- Gib keine Secrets aus.
- Wenn etwas nicht startet, analysiere Logs und melde Ursache.
- Während ich teste, beobachte relevante Logs und fasse Auffälligkeiten kompakt zusammen.
- Am Ende erstelle einen Testbericht mit Services, Ports, Fehlern und offenen Punkten.

Beginne mit einer Bestandsaufnahme der Projektstruktur und sag mir dann, welche Services Du starten wirst.
```

## Optionaler späterer Ausbau

Dieses Runbook kann später erweitert werden um:

- feste Container-Namen
- feste Portliste
- bekannte Health-Endpunkte
- tmux-basierte Log-Ansicht
- Makefile-/Justfile-Kommandos
- automatisierte Smoke-Tests
- automatische Testdaten
- definierte Stop-Prozedur ohne Datenverlust
- separaten Raspberry-Pi-Rollout-Modus
