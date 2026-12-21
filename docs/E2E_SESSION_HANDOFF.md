# Local E2E Session Handoff

Stand: 2026-06-08

## Getesteter Ablauf

- Water-Level-Sensor erzeugt im Dev-Modus Mock-Temperaturen.
- Core API ruft die Werte ab, speichert Raw-Daten und Datenpunkte und bestaetigt sie beim Sensor.
- EmberNet AI analysiert faellige Daten mit lokalem Ollama (`llama3.2:3b`).
- Analyseergebnisse werden erfolgreich in der Core API gespeichert.
- Automatische Scheduler-Laeufe wurden ueber mehrere Stunden erfolgreich beobachtet.
- Hub-Scheduler erreicht die Core API stabil.

## Behobener Fehler

`embernet-ai/src/Service/CoreApiClient.php::getSensorNotes()` initialisierte bei einer
leeren Notizliste das Rueckgabearray nicht. Der Fix initialisiert `$dtoArray = []`.

Regressionstest:

`apps/embernet-ai/tests/Service/CoreApiClientTest.php`

Die gesamte AI-Test-Suite lief danach erfolgreich mit 76 Tests und 115 Assertions.

## Offener Punkt

`SensorAnalysisState.unanalysed_points_count` kann durch Daten, die waehrend einer
laufenden AI-Analyse eintreffen, vom tatsaechlichen Bestand abweichen. Die Daten gehen
nicht verloren: Auswahl und Verarbeitung basieren auf `ai_analysed_at IS NULL`.

Ein TODO steht an der Ruecksetzung in:

`apps/embernet-core-api/src/Service/SensorAnalysisStateService.php`

Spaetere Loesung: Verbleibende unanalysierte Punkte beim Analyseabschluss atomar zaehlen
und den State-Counter daraus setzen.

## Runbook-Erkenntnisse

- Das Docker-Netzwerk `embernet-dev` muss vor dem Start existieren.
- Die vier `docker run`-basierten `bin/dev.sh` muessen aus ihrem App-Verzeichnis laufen,
  da sie `$(pwd)` mounten.
- `apps/embernet-ai/.env.dev` verwendet noch den alten Core-Host
  `http://core-api-devcontainer`; korrekt ist `http://embernet-core-api`.
- Im AI-Dev-Container startet `bin/dev.sh` Ollama nicht. Fuer lokale Analysen muss
  `ollama serve` laufen und das Modell vorhanden sein.
- Nach Codeaenderungen muessen lang laufende Messenger-Worker neu gestartet werden,
  damit sie den neuen PHP-Code laden.
- Core API benoetigt fuer automatische Sensorchecks neben `sensorcheck` und
  `sensorfetch` auch `scheduler_default`.

## Aktueller lokaler Zustand

- Alle EmberNet-Container entfernt.
- EmberNet-Datenbankvolumes entfernt.
- Docker-Netzwerk `embernet-dev` entfernt.
- Dev-Images bleiben vorhanden.
- Alle `apps/*/vendor` und Webclient-`node_modules` entfernt.
- SQLite-Sensordaten unter `apps/embernet-water-level-sensor/var/data/data.db` erhalten.
- Quellcode und bestehende Aenderungen wurden nicht entfernt.

