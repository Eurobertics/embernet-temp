# embernet-ai — CLAUDE.md

## Projektrolle

**embernet-ai** ist ein autonomer KI-Worker-Service. Er pollt die `embernet-core-api` nach Sensoren mit noch nicht analysierten Datenpunkten, baut Analyse-Prompts, ruft ein externes AI-Backend auf (OpenAI oder Ollama), und schreibt die Ergebnisse zurück an die Core-API.

## Tech Stack

- **PHP 8.4** / **Symfony 8.0**
- **Symfony Scheduler** — periodische Analyse-Läufe
- **Symfony Messenger** — optional für asynchrone Verarbeitung
- Kein Doctrine / keine eigene Datenbank — zustandslos, alle Daten kommen von der Core-API

## Architektur

```
Schedule / RunAnalysisCommand
    → AnalysisService::runAnalysis()
        → CoreApiClient: GET /api/v1/analysis-states  (Sensoren mit pending points)
        → für jeden Sensor mit unanalysed_points_count > 0:
            → CoreApiClient: GET /api/v1/sensor-datapoints
            → CoreApiClient: GET /api/v1/sensor-notes
            → AnalysisContextBuilder::build()         (historische Daten, Anomalien)
            → AiPromptBuilder::build()                (Prompt aus config/prompts/ai_prompt.yaml)
            → AiBackendClient::analyse()              (HTTP-Call an OpenAI / Ollama)
            → AiAnalysisResultMapper::map()           (Ergebnis normalisieren)
            → CoreApiClient: POST /api/v1/analysis-results
```

## Wichtige Klassen

| Klasse | Pfad | Aufgabe |
|---|---|---|
| `RunAnalysisCommand` | `src/Command/` | Scheduled CLI-Kommando, Einstiegspunkt |
| `AnalysisService` | `src/Service/` | Haupt-Orchestrierung |
| `CoreApiClient` | `src/Service/` | Alle HTTP-Calls zur Core-API |
| `AiBackendClient` | `src/Service/` | HTTP-Calls an das AI-Backend (OpenAI/Ollama) |
| `AiPromptBuilder` | `src/Service/` | Prompt-Generierung aus YAML-Template |
| `AiAnalysisResultMapper` | `src/Service/` | Konvertiert AI-Antwort → `AiAnalysisResultDto` |
| `AnalysisContextBuilder` | `src/Service/` | Aggregiert Kontext (Notizen, historische Daten) |

## Prompt-Konfiguration

Prompts werden aus `config/prompts/ai_prompt.yaml` geladen. Für neue Sensor-Typen oder geänderte Analyse-Anforderungen dort anpassen, nicht im PHP-Code.

## DTOs

- `AnalysisStateDto` — repräsentiert einen Eintrag aus `GET /analysis-states`
- `SensorDataPointDto` — ein einzelner Messwert
- `AiAnalysisResultDto` — normalisiertes Analyse-Ergebnis zum Zurückschreiben
- `SensorNotesDto` — Notizen zum Sensor

## Enums

- `SensorType` — Typen von Sensoren (z.B. `Temperature`)
- `SensorUnit` — Maßeinheiten der Messwerte
- `ResultStatus` — Status des Analyse-Ergebnisses (`ok`, `error`, ...)
- `SensorNoteCreator` — wer hat die Notiz erstellt (System / User / AI)

## Gemeinsame Konventionen

- Alle Core-API-Aufrufe laufen ausschließlich über `CoreApiClient`
- Die Core-API antwortet immer im Format `{"status": "ok", "data": {...}}` — bei `status != "ok"` Exception werfen
- PHP 8.4 Features bevorzugen (enums, readonly, match)
- Kein Doctrine, keine eigene DB

## Common Commands

```bash
# Analyse manuell triggern
docker exec embernet-ai php bin/console embernet:analysis:run

# Cache leeren
docker exec embernet-ai php bin/console cache:clear

# Tests ausführen (falls vorhanden)
docker exec embernet-ai vendor/bin/phpunit
```

## Umgebungsvariablen

| Variable | Beschreibung |
|---|---|
| `EMBERNET_CORE_API_URL` | URL der embernet-core-api (z.B. `http://embernet-core-api/`) |
| `EMBERNET_API_TOKEN` | Bearer-Token für Core-API-Zugriff |
| `AI_BACKEND_URL` | URL des AI-Backends (OpenAI oder Ollama Endpoint) |
| `AI_BACKEND_API_KEY` | API-Key für das AI-Backend |
| `APP_ENV` | `dev` / `prod` |
